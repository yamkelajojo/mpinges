import { useState } from 'react';
import {
  Page,
  Card,
  Select,
  Button,
  TextField,
  BlockStack,
  Text,
  Banner,
} from '@shopify/polaris';
import { checkout } from '@/lib/api';

export default function Checkout({ addresses = [], paymentDriver = 'mock', cart }) {
  const [addressId, setAddressId] = useState(addresses[0]?.id ?? '');
  const [guestEmail, setGuestEmail] = useState('');
  const [guestName, setGuestName] = useState('');
  const [line1, setLine1] = useState('');
  const [city, setCity] = useState('');
  const [country, setCountry] = useState('ZA');

  const options = [
    { label: 'Use a saved address', value: '' },
    ...addresses.map((a) => ({
      label: `${a.line1}, ${a.city}`,
      value: String(a.id),
    })),
  ];

  const items = cart?.items ?? [];
  const subtotal = items.reduce((sum, i) => sum + i.quantity * Number(i.unit_price), 0);
  const shipping = subtotal >= 1000 ? 0 : 99;

  function submit() {
    checkout({
      address_id: addressId ? Number(addressId) : undefined,
      line1: addressId ? undefined : line1,
      city: addressId ? undefined : city,
      country,
      guest_email: guestEmail || undefined,
      guest_name: guestName || undefined,
    });
  }

  return (
    <Page title="Checkout" backAction={{ content: 'Cart', url: '/cart' }}>
      <BlockStack gap="400">
        {paymentDriver !== 'stripe' && (
          <Banner tone="info">
            Payments are running in local mock mode: your order is marked paid immediately so
            refunds and fulfilment can be tested without Stripe keys.
          </Banner>
        )}

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Delivery
            </Text>
            {addresses.length > 0 && (
              <Select label="Saved address" options={options} value={String(addressId)} onChange={setAddressId} />
            )}

            {!addressId && (
              <>
                <TextField label="Full name" value={guestName} onChange={setGuestName} autoComplete="name" />
                <TextField label="Street address" value={line1} onChange={setLine1} autoComplete="street-address" />
                <TextField label="City" value={city} onChange={setCity} autoComplete="address-level2" />
                <TextField label="Country code" value={country} onChange={setCountry} autoComplete="country" />
              </>
            )}

            {addresses.length === 0 && (
              <TextField
                label="Email for the receipt"
                type="email"
                value={guestEmail}
                onChange={setGuestEmail}
                autoComplete="email"
              />
            )}
          </BlockStack>
        </Card>

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Summary
            </Text>
            <Text as="p">Subtotal: R {subtotal.toFixed(2)}</Text>
            <Text as="p">Shipping: R {shipping.toFixed(2)}</Text>
            <Text as="p" variant="headingMd">
              Total: R {(subtotal + shipping).toFixed(2)}
            </Text>
            <Button variant="primary" onClick={submit} disabled={items.length === 0}>
              {paymentDriver === 'stripe' ? 'Pay with Stripe' : 'Place order (mock payment)'}
            </Button>
          </BlockStack>
        </Card>
      </BlockStack>
    </Page>
  );
}
