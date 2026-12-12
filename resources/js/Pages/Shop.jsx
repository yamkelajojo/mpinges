import { Page, Layout, Text, BlockStack, Pagination, EmptyState } from '@shopify/polaris';
import { router } from '@inertiajs/react';
import { ProductCard } from '@/Components/ProductCard';

export default function Shop({ products, categories = [] }) {
  const items = products?.data ?? [];

  return (
    <Page title="Shop" subtitle="Filter by category, size, or colour.">
      <BlockStack gap="400">
        <Text as="p" variant="bodyMd">
          Categories: {categories.join(' · ')}
        </Text>

        {items.length === 0 ? (
          <EmptyState heading="Nothing here yet" image="">
            <p>New pieces are added regularly.</p>
          </EmptyState>
        ) : (
          <Layout>
            {items.map((product) => (
              <Layout.Section key={product.id} variant="oneThird">
                <ProductCard product={product} variant={product.variants?.[0]} />
              </Layout.Section>
            ))}
          </Layout>
        )}

        {products?.last_page > 1 && (
          <Pagination
            hasPrevious={products.current_page > 1}
            onPrevious={() => router.get(products.prev_page_url)}
            hasNext={products.current_page < products.last_page}
            onNext={() => router.get(products.next_page_url)}
          />
        )}
      </BlockStack>
    </Page>
  );
}
