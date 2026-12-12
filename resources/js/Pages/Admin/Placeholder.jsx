import { Page, Card, Text, BlockStack } from '@shopify/polaris';
import { RoleScopedNav } from '@/Components/RoleScopedNav';

export default function Placeholder({ section }) {
  return (
    <Page title={section}>
      <BlockStack gap="400">
        <RoleScopedNav role={section === 'Payouts' || section === 'Settings' || section === 'Staff' ? 'seller' : 'supervisor'} />
        <Card>
          <Text as="p">
            The {section.toLowerCase()} surface is reserved for the boutique owner. The data model
            and role gate are in place; the detailed workflow is the next slice.
          </Text>
        </Card>
      </BlockStack>
    </Page>
  );
}
