// Product imagery (D15): use the first real image URL, otherwise a brand
// placeholder. Images are remote URLs for now (fakestoreapi seed data);
// real uploads come later.
export const PRODUCT_PLACEHOLDER =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
      <rect width="160" height="160" fill="#f9edf4"/>
      <circle cx="80" cy="80" r="44" fill="none" stroke="#DA1884" stroke-opacity="0.45" stroke-width="2"/>
      <text x="80" y="88" text-anchor="middle" font-family="Josefin Sans, sans-serif" font-size="26" fill="#DA1884" fill-opacity="0.75">M</text>
    </svg>`,
  );

export function productImage(product?: { images?: string[] | null } | null): string {
  const first = product?.images?.find((url) => typeof url === 'string' && url.trim().length > 0);

  return first ?? PRODUCT_PLACEHOLDER;
}
