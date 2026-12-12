import { Page, Card, DataTable } from '@shopify/polaris';

export default function Delivery({ deliveries }) {
  const rows = (deliveries?.data ?? []).map((d) => [
    d.reference ?? '—',
    d.order?.customer?.name ?? 'Guest',
    d.status,
    d.adapter,
  ]);

  return (
    <Page title="Delivery">
      <Card>
        <DataTable
          columnContentTypes={['text', 'text', 'text', 'text']}
          headings={['Reference', 'Customer', 'Status', 'Adapter']}
          rows={rows}
        />
      </Card>
    </Page>
  );
}
