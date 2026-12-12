import { useState } from 'react';
import { useForm, usePage, router } from '@inertiajs/react';
import {
  Page,
  Card,
  Text,
  TextField,
  Select,
  Button,
  FormLayout,
  BlockStack,
  InlineStack,
  DataTable,
  Thumbnail,
  Badge,
  Banner,
  Modal,
  Divider,
} from '@shopify/polaris';
import { RoleScopedNav } from '@/Components/RoleScopedNav';
import { productImage } from '@/lib/images';

export default function CatalogProduct({
  product,
  categories = ['women'],
  statuses = ['active'],
  sizes = ['M'],
}) {
  const { flash } = usePage().props;
  const role = usePage().props.auth?.user?.role ?? 'seller';
  const variants = product.variants ?? [];

  const productForm = useForm({
    title: product.title ?? '',
    category: product.category ?? categories[0],
    status: product.status ?? 'active',
    base_price: product.base_price ?? '',
    description: product.description ?? '',
    material: product.material ?? '',
    brand: product.brand ?? '',
    season: product.season ?? '',
    images: (product.images ?? []).join('\n'),
  });

  const blankVariant = {
    size: sizes[2] ?? 'M',
    color_name: 'Black',
    color_hex: '#1a1a1a',
    price: product.base_price ?? '',
    stock: '0',
    sku: '',
    image: '',
  };

  const variantForm = useForm(blankVariant);
  const [editingVariant, setEditingVariant] = useState(null);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [archiveOpen, setArchiveOpen] = useState(false);

  function saveProduct(event) {
    event.preventDefault();
    productForm.patch(`/admin/catalog/${product.id}`, {
      transform: (payload) => ({
        ...payload,
        images: payload.images
          .split('\n')
          .map((url) => url.trim())
          .filter(Boolean),
      }),
    });
  }

  function editVariant(variant) {
    setEditingVariant(variant);
    variantForm.setData({
      size: variant.size ?? '',
      color_name: variant.color_name ?? '',
      color_hex: variant.color_hex ?? '',
      price: variant.price ?? '',
      stock: String(variant.stock ?? 0),
      sku: variant.sku ?? '',
      image: variant.image ?? '',
    });
  }

  function cancelVariantEdit() {
    setEditingVariant(null);
    variantForm.reset();
  }

  function saveVariant(event) {
    event.preventDefault();

    if (editingVariant) {
      variantForm.patch(`/admin/catalog/${product.id}/variants/${editingVariant.id}`, {
        onSuccess: () => cancelVariantEdit(),
      });
    } else {
      variantForm.post(`/admin/catalog/${product.id}/variants`, {
        onSuccess: () => variantForm.reset(),
      });
    }
  }

  const variantRows = variants.map((variant) => [
    variant.size,
    variant.color_name,
    `R ${Number(variant.price).toFixed(2)}`,
    String(variant.stock),
    variant.sku ?? '—',
    <InlineStack key={`actions-${variant.id}`} gap="200">
      <Button size="slim" onClick={() => editVariant(variant)}>
        Edit
      </Button>
      <Button size="slim" tone="critical" onClick={() => setDeleteTarget(variant)}>
        Delete
      </Button>
    </InlineStack>,
  ]);

  return (
    <Page
      title={product.title}
      backAction={{ content: 'Catalog', url: '/admin/catalog' }}
      primaryAction={{ content: 'Archive product', onAction: () => setArchiveOpen(true) }}
    >
      <BlockStack gap="400">
        <RoleScopedNav role={role} />

        {flash?.success && <Banner tone="success">{flash.success}</Banner>}
        {flash?.error && <Banner tone="critical">{flash.error}</Banner>}

        <Card>
          <BlockStack gap="300">
            <InlineStack gap="300" blockAlign="center">
              <Thumbnail source={productImage(product)} alt={product.title} size="large" />
              <BlockStack gap="100">
                <Text as="h2" variant="headingMd">
                  Product details
                </Text>
                <InlineStack gap="200">
                  <Badge tone={product.status === 'active' ? 'success' : 'attention'}>{product.status}</Badge>
                  <Text as="span" tone="subdued">
                    {product.slug}
                  </Text>
                </InlineStack>
              </BlockStack>
            </InlineStack>

            <form onSubmit={saveProduct}>
              <FormLayout>
                <FormLayout.Group>
                  <TextField
                    label="Title"
                    value={productForm.data.title}
                    onChange={(title) => productForm.setData('title', title)}
                    error={productForm.errors.title}
                    autoComplete="off"
                  />
                  <Select
                    label="Category"
                    options={categories.map((value) => ({ label: value, value }))}
                    value={productForm.data.category}
                    onChange={(category) => productForm.setData('category', category)}
                  />
                  <Select
                    label="Status"
                    options={statuses.map((value) => ({ label: value, value }))}
                    value={productForm.data.status}
                    onChange={(status) => productForm.setData('status', status)}
                  />
                </FormLayout.Group>
                <TextField
                  label="Base price (ZAR)"
                  type="number"
                  value={productForm.data.base_price}
                  onChange={(base_price) => productForm.setData('base_price', base_price)}
                  error={productForm.errors.base_price}
                  autoComplete="off"
                />
                <TextField
                  label="Description"
                  value={productForm.data.description}
                  onChange={(description) => productForm.setData('description', description)}
                  multiline={3}
                  autoComplete="off"
                />
                <FormLayout.Group>
                  <TextField
                    label="Material"
                    value={productForm.data.material}
                    onChange={(material) => productForm.setData('material', material)}
                    autoComplete="off"
                  />
                  <TextField
                    label="Brand"
                    value={productForm.data.brand}
                    onChange={(brand) => productForm.setData('brand', brand)}
                    autoComplete="off"
                  />
                  <TextField
                    label="Season"
                    value={productForm.data.season}
                    onChange={(season) => productForm.setData('season', season)}
                    autoComplete="off"
                  />
                </FormLayout.Group>
                <TextField
                  label="Image URLs (one per line)"
                  value={productForm.data.images}
                  onChange={(images) => productForm.setData('images', images)}
                  multiline={2}
                  error={productForm.errors.images}
                  autoComplete="off"
                />
                <Button submit variant="primary" loading={productForm.processing}>
                  Save product
                </Button>
              </FormLayout>
            </form>
          </BlockStack>
        </Card>

        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Variants
            </Text>
            {variantRows.length === 0 ? (
              <Text as="p">No variants yet.</Text>
            ) : (
              <DataTable
                columnContentTypes={['text', 'text', 'text', 'text', 'text', 'text']}
                headings={['Size', 'Colour', 'Price', 'Stock', 'SKU', '']}
                rows={variantRows}
              />
            )}
          </BlockStack>
        </Card>

        <Card>
          <BlockStack gap="300">
            <InlineStack align="space-between" blockAlign="center">
              <Text as="h2" variant="headingMd">
                {editingVariant ? `Edit variant ${editingVariant.sku}` : 'Add a variant'}
              </Text>
              {editingVariant && <Button onClick={cancelVariantEdit}>Cancel edit</Button>}
            </InlineStack>
            <form onSubmit={saveVariant}>
              <FormLayout>
                <FormLayout.Group>
                  <TextField
                    label="Size"
                    value={variantForm.data.size}
                    onChange={(size) => variantForm.setData('size', size)}
                    error={variantForm.errors.size}
                    autoComplete="off"
                  />
                  <TextField
                    label="Colour"
                    value={variantForm.data.color_name}
                    onChange={(color_name) => variantForm.setData('color_name', color_name)}
                    error={variantForm.errors.color_name}
                    autoComplete="off"
                  />
                  <TextField
                    label="Colour hex"
                    value={variantForm.data.color_hex}
                    onChange={(color_hex) => variantForm.setData('color_hex', color_hex)}
                    autoComplete="off"
                  />
                </FormLayout.Group>
                <FormLayout.Group>
                  <TextField
                    label="Price (ZAR)"
                    type="number"
                    value={variantForm.data.price}
                    onChange={(price) => variantForm.setData('price', price)}
                    error={variantForm.errors.price}
                    autoComplete="off"
                  />
                  <TextField
                    label="Stock"
                    type="number"
                    value={variantForm.data.stock}
                    onChange={(stock) => variantForm.setData('stock', stock)}
                    error={variantForm.errors.stock}
                    autoComplete="off"
                  />
                  <TextField
                    label="SKU"
                    value={variantForm.data.sku}
                    onChange={(sku) => variantForm.setData('sku', sku)}
                    helpText="Generated when left blank."
                    autoComplete="off"
                  />
                </FormLayout.Group>
                <TextField
                  label="Variant image URL"
                  value={variantForm.data.image}
                  onChange={(image) => variantForm.setData('image', image)}
                  autoComplete="off"
                />
                <Button submit variant="primary" loading={variantForm.processing}>
                  {editingVariant ? 'Save variant' : 'Add variant'}
                </Button>
              </FormLayout>
            </form>
          </BlockStack>
        </Card>
      </BlockStack>

      <Modal
        open={archiveOpen}
        onClose={() => setArchiveOpen(false)}
        title="Archive this product?"
        primaryAction={{
          content: 'Archive',
          destructive: true,
          onAction: () => {
            setArchiveOpen(false);
            router.delete(`/admin/catalog/${product.id}`);
          },
        }}
        secondaryActions={[{ content: 'Cancel', onAction: () => setArchiveOpen(false) }]}
      >
        <Modal.Section>
          <Text as="p">
            The product stays in order history but disappears from the shop. You can reactivate it
            later by changing its status back to active.
          </Text>
        </Modal.Section>
      </Modal>

      <Modal
        open={deleteTarget !== null}
        onClose={() => setDeleteTarget(null)}
        title="Delete this variant?"
        primaryAction={{
          content: 'Delete',
          destructive: true,
          onAction: () => {
            const target = deleteTarget;
            setDeleteTarget(null);
            router.delete(`/admin/catalog/${product.id}/variants/${target.id}`, {
              preserveScroll: true,
              onSuccess: () => {
                if (editingVariant?.id === target.id) cancelVariantEdit();
              },
            });
          },
        }}
        secondaryActions={[{ content: 'Cancel', onAction: () => setDeleteTarget(null) }]}
      >
        <Modal.Section>
          <BlockStack gap="200">
            <Text as="p">
              {deleteTarget?.size} / {deleteTarget?.color_name} will be removed permanently.
            </Text>
            <Divider />
            <Text as="p" tone="subdued">
              Variants that appear in an order are protected and cannot be deleted.
            </Text>
          </BlockStack>
        </Modal.Section>
      </Modal>
    </Page>
  );
}
