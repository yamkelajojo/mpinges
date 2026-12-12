import { useState } from 'react';
import {
  Page,
  Card,
  BlockStack,
  InlineStack,
  Text,
  Badge,
  Select,
  TextField,
  Button,
  Banner,
} from '@shopify/polaris';
import { router } from '@inertiajs/react';
import { resolveDispute } from '@/lib/api';

const RESOLUTIONS = [
  { label: 'Full refund', value: 'refund' },
  { label: 'Partial refund', value: 'partial' },
  { label: 'Reject claim', value: 'reject' },
];

function money(value) {
  return `R ${Number(value ?? 0).toFixed(2)}`;
}

function DisputeCard({ dispute, canResolve }) {
  const [resolution, setResolution] = useState('refund');
  const [amount, setAmount] = useState('');
  const [note, setNote] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const payment = dispute.order?.payment;
  const remaining = payment ? Number(payment.amount) - Number(payment.refunded_amount ?? 0) : 0;
  const resolved = dispute.status === 'resolved';

  async function submit(status, forcedResolution) {
    const chosen = forcedResolution ?? resolution;
    setBusy(true);
    setError('');

    try {
      await resolveDispute(dispute.id, {
        status,
        ...(status === 'resolved' ? { resolution: chosen } : {}),
        ...(status === 'resolved' && chosen === 'partial' ? { refund_amount: Number(amount) } : {}),
        ...(note ? { note } : {}),
      });
      router.reload();
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card>
      <BlockStack gap="300">
        <InlineStack align="space-between" blockAlign="center">
          <Text as="h2" variant="headingMd">
            Dispute #{dispute.id} &mdash; order #{dispute.order?.id}
          </Text>
          <InlineStack gap="200">
            <Badge tone={resolved ? 'success' : dispute.status === 'review' ? 'attention' : 'info'}>
              {dispute.status}
            </Badge>
            {dispute.resolution && <Badge>{dispute.resolution}</Badge>}
          </InlineStack>
        </InlineStack>

        <Text as="p">
          <strong>{dispute.reason}</strong>
          {dispute.note ? ` — ${dispute.note}` : ''}
        </Text>

        <Text as="p" tone="subdued">
          {dispute.customer?.name ?? dispute.order?.customer?.name ?? 'Guest'} · paid{' '}
          {money(payment?.amount)} · already refunded {money(payment?.refunded_amount)} ·{' '}
          remaining {money(remaining)}
        </Text>

        {resolved ? (
          <BlockStack gap="100">
            {dispute.refund_amount && (
              <Text as="p">
                Refunded {money(dispute.refund_amount)} · reference {dispute.refund_reference}
              </Text>
            )}
            {dispute.resolution_note && <Text as="p">Note: {dispute.resolution_note}</Text>}
            <Text as="p" tone="subdued">
              Resolved by {dispute.resolved_by?.name ?? 'staff'}
              {dispute.resolved_at ? ` on ${new Date(dispute.resolved_at).toLocaleString()}` : ''}
            </Text>
          </BlockStack>
        ) : canResolve ? (
          <BlockStack gap="200">
            {error && <Banner tone="critical">{error}</Banner>}
            <Select label="Resolution" options={RESOLUTIONS} value={resolution} onChange={setResolution} />
            {resolution === 'partial' && (
              <TextField
                label="Refund amount (ZAR)"
                type="number"
                value={amount}
                onChange={setAmount}
                autoComplete="off"
                helpText={`Up to ${money(remaining)} remains refundable.`}
              />
            )}
            <TextField label="Resolution note (optional)" value={note} onChange={setNote} multiline={2} />
            <InlineStack gap="200">
              {dispute.status === 'open' && (
                <Button disabled={busy} onClick={() => submit('review')}>
                  Move to review
                </Button>
              )}
              <Button variant="primary" disabled={busy} onClick={() => submit('resolved')}>
                Resolve
              </Button>
              <Button tone="critical" disabled={busy} onClick={() => submit('resolved', 'reject')}>
                Reject claim
              </Button>
            </InlineStack>
          </BlockStack>
        ) : (
          <Text as="p" tone="subdued">
            Only sellers and developers can resolve disputes.
          </Text>
        )}
      </BlockStack>
    </Card>
  );
}

export default function Disputes({ disputes, role = 'supervisor' }) {
  const rows = disputes?.data ?? [];
  const canResolve = ['seller', 'developer'].includes(role);

  return (
    <Page title="Disputes">
      <BlockStack gap="400">
        {rows.length === 0 && (
          <Card>
            <Text as="p">No disputes yet.</Text>
          </Card>
        )}
        {rows.map((dispute) => (
          <DisputeCard key={dispute.id} dispute={dispute} canResolve={canResolve} />
        ))}
      </BlockStack>
    </Page>
  );
}
