import { Page, Card, Text, BlockStack, Layout, Badge } from '@shopify/polaris';
import { RoleScopedNav } from '@/Components/RoleScopedNav';

export default function Dashboard({ role, stats = {}, recentOrders = [] }) {
  return (
    <Page title="Admin">
      <BlockStack gap="400">
        <RoleScopedNav role={role} />
        <Layout>
          {Object.entries(stats).map(([key, value]) => (
            <Layout.Section key={key} variant="oneThird">
              <Card>
                <BlockStack gap="100">
                  <Text as="p" variant="bodySm">
                    {key.replace(/_/g, ' ')}
                  </Text>
                  <Text as="p" variant="headingLg">
                    {value}
                  </Text>
                </BlockStack>
              </Card>
            </Layout.Section>
          ))}
        </Layout>
        <Card>
          <BlockStack gap="200">
            <Text as="h2" variant="headingMd">
              Recent orders
            </Text>
            {recentOrders.length === 0 && <Text as="p">No orders yet.</Text>}
            {recentOrders.map((order) => (
              <Text key={order.id} as="p">
                #{order.id} — {order.customer?.name ?? 'Guest'} — <Badge>{order.status}</Badge>
              </Text>
            ))}
          </BlockStack>
        </Card>
      </BlockStack>
    </Page>
  );
}
