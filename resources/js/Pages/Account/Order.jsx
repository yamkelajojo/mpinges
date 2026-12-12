import { useState } from 'react';
import { Page, Card, Link, Text, BlockStack, TextField, Button, Badge, List, InlineStack } from '@shopify/polaris';
import { router } from '@inertiajs/react';
import { OrderTimeline } from '@/Components/OrderTimeline';
import { DeliveryMap } from '@/Components/DeliveryMap';
import { ChatPanel } from '@/Components/ChatPanel';
import { googleMapsUrl } from '@/lib/maps';
import { openDispute } from '@/lib/api';

export default function Order({ order, chatMessages = [] }) {
  const address = order.address ?? {};
  const [reason, setReason] = useState('');
  const [note, setNote] = useState('');

  async function submitDispute() {
    if (!reason.trim()) return;
    await openDispute(order.id, reason, note);
    setReason('');
    setNote('');
    router.reload();
  }

  return (
    <Page title={`Order #${order.id}`} backAction={{ content: 'Orders', url: '/account/orders' }}>
      <BlockStack gap="400">
        <Card>
          <OrderTimeline status={order.status} />
        </Card>

        <Card>
          <BlockStack gap="200">
            <Text as="h2" variant="headingMd">
              Delivery
            </Text>
            <DeliveryMap lat={address.lat} lng={address.lng} address={address} />
            <Link url={googleMapsUrl(address)} external>
              Open in Google Maps
            </Link>
            {order.delivery && (
              <Text as="p">
                {order.delivery.adapter} reference: {order.delivery.reference} ({order.delivery.status})
              </Text>
            )}
          </BlockStack>
        </Card>

        <ChatPanel orderId={order.id} messages={chatMessages} />

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Disputes
            </Text>
            {order.disputes?.length > 0 ? (
              <List>
                {order.disputes.map((d) => (
                  <List.Item key={d.id}>
                    <BlockStack gap="100">
                      <InlineStack gap="200">
                        <Text as="span">{d.reason}</Text>
                        <Badge>{d.status}</Badge>
                        {d.resolution && <Badge tone={d.resolution === 'reject' ? 'critical' : 'success'}>{d.resolution}</Badge>}
                      </InlineStack>
                      {d.refund_amount && (
                        <Text as="p" tone="subdued">
                          Refunded R {Number(d.refund_amount).toFixed(2)} · reference {d.refund_reference}
                        </Text>
                      )}
                      {d.resolution_note && <Text as="p" tone="subdued">{d.resolution_note}</Text>}
                    </BlockStack>
                  </List.Item>
                ))}
              </List>
            ) : (
              <Text as="p">No disputes on this order.</Text>
            )}
            <TextField label="Reason" value={reason} onChange={setReason} autoComplete="off" />
            <TextField label="Details (optional)" value={note} onChange={setNote} multiline={3} />
            <Button onClick={submitDispute}>Open dispute</Button>
          </BlockStack>
        </Card>
      </BlockStack>
    </Page>
  );
}
