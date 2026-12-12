import { PRODUCT_PLACEHOLDER, productImage } from '@/lib/images';

test('uses the first product image when one exists', () => {
  expect(productImage({ images: ['https://fakestoreapi.com/img/a.jpg', 'https://fakestoreapi.com/img/b.jpg'] })).toBe(
    'https://fakestoreapi.com/img/a.jpg',
  );
});

test('falls back to the brand placeholder when a product has no image', () => {
  expect(productImage({ images: [] })).toBe(PRODUCT_PLACEHOLDER);
  expect(productImage(null)).toBe(PRODUCT_PLACEHOLDER);
  expect(PRODUCT_PLACEHOLDER.startsWith('data:image/svg+xml')).toBe(true);
});
