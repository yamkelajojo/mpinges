import { Card, Text, Button, Thumbnail, BlockStack, InlineStack, Badge } from '@shopify/polaris';
import { Link, router } from '@inertiajs/react';
import { addToCart } from '@/lib/api';
import { useCart } from '@/store/cart';

// Storefront product tile (D15). Clicking adds to the cart (Zustand for
// instant UI + server for persistence).
export function ProductCard({ product, variant }) {
  const add = useCart((s) => s.add);

  if (!variant) {
    return null;
  }

  return (
    <Card>
      <BlockStack gap="300">
        <Thumbnail source={product.images?.[0] ?? ''} alt={product.title} size="large" />
        <Text as="h2" variant="headingMd">
          {product.title}
        </Text>
        <Text as="p" variant="bodyMd">
          R {product.base_price}
        </Text>
        <Badge tone={variant.stock > 0 ? 'success' : 'critical'}>
          {variant.stock > 0 ? `${variant.stock} in stock` : 'Sold out'}
        </Badge>
        <InlineStack gap="200">
          <Link href={`/product/${product.slug ?? product.id}`}>View</Link>
          <Button
            disabled={variant.stock <= 0}
            onClick={() => {
              add(variant.id);
              addToCart(variant.id).then(() => router.reload({ only: ['cartCount'] }));
            }}
          >
            Add to cart
          </Button>
        </InlineStack>
      </BlockStack>
    </Card>
  );
}
