import { Page, Card, Text, Button, Layout, BlockStack, Banner } from '@shopify/polaris';
import { Link } from '@inertiajs/react';
import { ProductCard } from '@/Components/ProductCard';

export default function Home({ products = [] }) {
  return (
    <Page title="Mpinge's Fashion Boutique" subtitle="Mostly women's fashion — for everyone.">
      <BlockStack gap="500">
        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingLg">
              Subtle colour. Considered pieces.
            </Text>
            <Text as="p" variant="bodyLg">
              A mobile-first boutique for women&rsquo;s fashion, with menswear, kids, unisex
              pieces, and accessories.
            </Text>
            <Link href="/shop">
              <Button variant="primary">Shop the collection</Button>
            </Link>
          </BlockStack>
        </Card>

        {products.length > 0 && (
          <>
            <Text as="h2" variant="headingMd">
              New in
            </Text>
            <Layout>
              {products.map((product) => (
                <Layout.Section key={product.id} variant="oneThird">
                  <ProductCard product={product} variant={product.variants?.[0]} />
                </Layout.Section>
              ))}
            </Layout>
          </>
        )}

        {products.length === 0 && (
          <Banner tone="info" title="The rails are being stocked">
            Add products from the admin catalog and they will appear here.
          </Banner>
        )}
      </BlockStack>
    </Page>
  );
}
