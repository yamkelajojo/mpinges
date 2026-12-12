import { useForm } from '@inertiajs/react';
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
} from '@shopify/polaris';

export default function Catalog({ products }) {
  const rows = (products?.data ?? []).map((p) => [
    String(p.id),
    p.title,
    p.category,
    `R ${p.base_price}`,
    String(p.variants_count),
  ]);
  const { data, setData, post, processing, errors, reset } = useForm({
    title: '',
    category: 'women',
    base_price: '',
    description: '',
    size: 'M',
    color_name: 'Black',
    color_hex: '#1a1a1a',
    stock: '10',
  });

  function submit(event) {
    event.preventDefault();
    post('/admin/catalog', { onSuccess: () => reset() });
  }

  return (
    <Page title="Catalog">
      <BlockStack gap="400">
        <Card>
          <BlockStack gap="300">
            <Text as="h2" variant="headingMd">
              Add a product
            </Text>
            <form onSubmit={submit}>
              <FormLayout>
                <TextField label="Title" value={data.title} onChange={(title) => setData('title', title)} error={errors.title} />
                <Select
                  label="Category"
                  options={['women', 'men', 'kids', 'unisex', 'accessories'].map((value) => ({
                    label: value,
                    value,
                  }))}
                  value={data.category}
                  onChange={(category) => setData('category', category)}
                />
                <TextField label="Base price" type="number" value={data.base_price} onChange={(base_price) => setData('base_price', base_price)} error={errors.base_price} />
                <TextField label="Description" value={data.description} onChange={(description) => setData('description', description)} multiline={3} />
                <InlineStack gap="300">
                  <TextField label="Size" value={data.size} onChange={(size) => setData('size', size)} autoComplete="off" />
                  <TextField label="Colour" value={data.color_name} onChange={(color_name) => setData('color_name', color_name)} autoComplete="off" />
                  <TextField label="Stock" type="number" value={data.stock} onChange={(stock) => setData('stock', stock)} autoComplete="off" />
                </InlineStack>
                <Button submit loading={processing}>
                  Create product
                </Button>
              </FormLayout>
            </form>
          </BlockStack>
        </Card>
        <Card>
          <DataTable
            columnContentTypes={['text', 'text', 'text', 'text', 'text']}
            headings={['ID', 'Title', 'Category', 'Price', 'Variants']}
            rows={rows}
          />
        </Card>
      </BlockStack>
    </Page>
  );
}
