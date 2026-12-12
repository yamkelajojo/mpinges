import { Page, Card, Link, Text, BlockStack } from '@shopify/polaris';
import { OrderTimeline } from '@/Components/OrderTimeline';
import { DeliveryMap } from '@/Components/DeliveryMap';
import { ChatPanel } from '@/Components/ChatPanel';
import { googleMapsUrl } from '@/lib/maps';

export default function Order({ order, chatMessages = [] }) {
  const address = order.address ?? {};

  return (
    <Page title={`Order #${order.id}`}>
      <BlockStack gap="400">
        <Card>
          <OrderTimeline status={order.status} />
        </Card>
        <Card>
          <DeliveryMap lat={address.lat} lng={address.lng} address={address} />
          <Link url={googleMapsUrl(address)} external>
            Open in Google Maps
          </Link>
        </Card>
        <ChatPanel orderId={order.id} messages={chatMessages} />
      </BlockStack>
    </Page>
  );
}
