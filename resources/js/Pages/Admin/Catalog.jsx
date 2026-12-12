import { useForm } from '@inertiajs/react';
import { Link, router, usePage } from '@inertiajs/react';
import {
  Page,
  Card,
  Text,
  TextField,
  Select,
  Button,
  FormLayout,
  BlockStack,
  DataTable,
  InlineStack,
  Thumbnail,
  Badge,
  Banner,
  Pagination,
} from '@shopify/polaris';
import { RoleScopedNav } from '@/Components/RoleScopedNav';
import { productImage } from '@/lib/images';

export default function Catalog({
  products,
  categories = ['women'],
  statuses = ['active'],
  sizes = ['M'],
}) {
  const { flash } = usePage().props;
  const role = usePage().props.auth?.user?.role ?? 'seller';
  const rows = products?.data ?? [];

  const { data, setData, post, processing, errors, reset } = useForm({
    title: '',
    category: categories[0] ?? 'women',
    base_price: '',
    description: '',
    material: '',
    brand: '',
    season: '',
    status: 'active',
    images: '',
    size: sizes[2] ?? 'M',
    color_name: 'Black',
    color_hex: '#1a1a1a',
    stock: '10',
  });

  function submit(event) {
    event.preventDefault();
    post('/admin/catalog', {
      onSuccess: () => reset(),
      transform: (payload) => ({
        ...payload,
        images: payload.images
          .split('\n')
          .map((url) => url.trim())
          .filter(Boolean),
      }),
    });
  }

  const tableRows = rows.map((product) => [
    <InlineStack key={`img-${product.id}`} gap="200" blockAlign="center">
      <Thumbnail source={productImage(product)} alt={product.title} size="small" />
      <Text as="span" variant="bodyMd">
        {product.title}
      </Text>
    </InlineStack>,
    product.category,
    `R ${Number(product.base_price).toFixed(2)}`,
    String(product.variants_count),
    <Badge key={`status-${product.id}`} tone={product.status === 'active' ? 'success' : 'attention'}>
      {product.status}
    </Badge>,
    <Link key={`edit-${product.id}`} href={`/admin/catalog/${product.id}`}>
      Edit
    </Link>,
  ]);

  return (
    <Page title="Catalog" subtitle="Create pieces, edit details, and manage variants.">
      <BlockStack gap="400">
        <RoleScopedNav role={role} />

        {flash?.success && <Banner tone="success">{flash.success}</Banner>}
        {flash?.error && <Banner tone="critical">{flash.error}</Banner>}

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Add a product
            </Text>
            <form onSubmit={submit}>
              <FormLayout>
                <FormLayout.Group>
                  <TextField
                    label="Title"
                    value={data.title}
                    onChange={(title) => setData('title', title)}
                    error={errors.title}
                    autoComplete="off"
                  />
                  <Select
                    label="Category"
                    options={categories.map((value) => ({ label: value, value }))}
                    value={data.category}
                    onChange={(category) => setData('category', category)}
                  />
                  <Select
                    label="Status"
                    options={statuses.map((value) => ({ label: value, value }))}
                    value={data.status}
                    onChange={(status) => setData('status', status)}
                  />
                </FormLayout.Group>
                <TextField
                  label="Base price (ZAR)"
                  type="number"
                  value={data.base_price}
                  onChange={(base_price) => setData('base_price', base_price)}
                  error={errors.base_price}
                  autoComplete="off"
                />
                <TextField
                  label="Description"
                  value={data.description}
                  onChange={(description) => setData('description', description)}
                  multiline={3}
                  autoComplete="off"
                />
                <FormLayout.Group>
                  <TextField
                    label="Material"
                    value={data.material}
                    onChange={(material) => setData('material', material)}
                    autoComplete="off"
                  />
                  <TextField
                    label="Brand"
                    value={data.brand}
                    onChange={(brand) => setData('brand', brand)}
                    autoComplete="off"
                  />
                  <TextField
                    label="Season"
                    value={data.season}
                    onChange={(season) => setData('season', season)}
                    autoComplete="off"
                  />
                </FormLayout.Group>
                <TextField
                  label="Image URLs (one per line)"
                  value={data.images}
                  onChange={(images) => setData('images', images)}
                  multiline={2}
                  helpText="Remote URLs for now. Products without an image show the brand placeholder."
                  error={errors.images}
                  autoComplete="off"
                />

                <Text as="h3" variant="headingSm">
                  First variant
                </Text>
                <FormLayout.Group>
                  <TextField
                    label="Size"
                    value={data.size}
                    onChange={(size) => setData('size', size)}
                    error={errors.size}
                    autoComplete="off"
                  />
                  <TextField
                    label="Colour"
                    value={data.color_name}
                    onChange={(color_name) => setData('color_name', color_name)}
                    error={errors.color_name}
                    autoComplete="off"
                  />
                  <TextField
                    label="Colour hex"
                    value={data.color_hex}
                    onChange={(color_hex) => setData('color_hex', color_hex)}
                    autoComplete="off"
                  />
                  <TextField
                    label="Stock"
                    type="number"
                    value={data.stock}
                    onChange={(stock) => setData('stock', stock)}
                    error={errors.stock}
                    autoComplete="off"
                  />
                </FormLayout.Group>

                <Button submit variant="primary" loading={processing}>
                  Create product
                </Button>
              </FormLayout>
            </form>
          </BlockStack>
        </Card>

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Products
            </Text>
            {tableRows.length === 0 ? (
              <Text as="p">No products yet.</Text>
            ) : (
              <DataTable
                columnContentTypes={['text', 'text', 'text', 'text', 'text', 'text']}
                headings={['Product', 'Category', 'Price', 'Variants', 'Status', '']}
                rows={tableRows}
              />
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
        </Card>
      </BlockStack>
    </Page>
  );
}
