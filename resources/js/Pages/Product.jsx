import { useState } from 'react';
import { Page, Card, Text, Button, Layout, BlockStack, Badge, Thumbnail } from '@shopify/polaris';
import { router } from '@inertiajs/react';
import { VariantPicker } from '@/Components/VariantPicker';
import { ProductCard } from '@/Components/ProductCard';
import { addToCart } from '@/lib/api';
import { productImage } from '@/lib/images';
import { useCart } from '@/store/cart';

export default function Product({ product, related = [] }) {
  const [variantId, setVariantId] = useState(product.variants?.[0]?.id ?? null);
  const [added, setAdded] = useState(false);
  const add = useCart((s) => s.add);
  const variant = product.variants?.find((v) => v.id === variantId);

  return (
    <Page title={product.title} backAction={{ content: 'Shop', url: '/shop' }}>
      <BlockStack gap="500">
        <Card>
          <BlockStack gap="300">
            <Thumbnail source={productImage(product)} alt={product.title} size="large" />
            <Text as="p" variant="bodyLg">
              {product.description}
            </Text>
            <Text as="p" variant="headingMd">
              R {variant?.price ?? product.base_price}
            </Text>
            <Badge tone={variant?.stock > 0 ? 'success' : 'critical'}>
              {variant?.stock > 0 ? `${variant.stock} in stock` : 'Sold out'}
            </Badge>
            <VariantPicker variants={product.variants} value={variantId} onChange={setVariantId} />
            <Button
              variant="primary"
              disabled={!variantId || variant?.stock <= 0}
              onClick={() => {
                if (variantId) {
                  add(variantId);
                  addToCart(variantId).then(() => {
                    setAdded(true);
                    setTimeout(() => setAdded(false), 1400);
                    router.reload({ only: ['cartCount'] });
                  });
                }
              }}
            >
              {added ? 'Added to cart' : 'Add to cart'}
            </Button>
          </BlockStack>
        </Card>

        {related.length > 0 && (
          <>
            <Text as="h2" variant="headingMd">
              You may also like
            </Text>
            <Layout>
              {related.map((p) => (
                <Layout.Section key={p.id} variant="oneThird">
                  <ProductCard product={p} variant={p.variants?.[0]} />
                </Layout.Section>
              ))}
            </Layout>
          </>
        )}
      </BlockStack>
    </Page>
  );
}
