import { useState } from 'react';
import { Card, Text, Button, Thumbnail, BlockStack, InlineStack, Badge } from '@shopify/polaris';
import { Link, router } from '@inertiajs/react';
import { addToCart } from '@/lib/api';
import { useCart } from '@/store/cart';
import { productImage } from '@/lib/images';

// Storefront product tile (D15). Clicking adds to the cart (Zustand for
// instant UI + server for persistence).
export function ProductCard({ product, variant }) {
  const add = useCart((s) => s.add);
  const [added, setAdded] = useState(false);

  if (!variant) {
    return null;
  }

  return (
    <Card>
      <BlockStack gap="300">
        <Thumbnail source={productImage(product)} alt={product.title} size="large" />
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
              addToCart(variant.id).then(() => {
                setAdded(true);
                setTimeout(() => setAdded(false), 1400);
                router.reload({ only: ['cartCount'] });
              });
            }}
          >
            {added ? 'Added to cart' : 'Add to cart'}
          </Button>
        </InlineStack>
      </BlockStack>
    </Card>
  );
}
