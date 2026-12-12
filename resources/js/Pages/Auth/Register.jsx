import { useForm, Link } from '@inertiajs/react';
import { Page, Card, FormLayout, TextField, Button, BlockStack, Text } from '@shopify/polaris';

export default function Register() {
  const { data, setData, post, processing, errors } = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
  });

  function submit(event) {
    event.preventDefault();
    post('/register');
  }

  return (
    <Page title="Create your account" narrowWidth>
      <Card>
        <form onSubmit={submit}>
          <FormLayout>
            <BlockStack gap="200">
              <Text as="p" variant="bodyMd">
                Join Mpinge&rsquo;s for order tracking, saved addresses, and encrypted order chat.
              </Text>
            </BlockStack>
            <TextField label="Name" value={data.name} onChange={(name) => setData('name', name)} error={errors.name} autoComplete="name" />
            <TextField label="Email" type="email" value={data.email} onChange={(email) => setData('email', email)} error={errors.email} autoComplete="email" />
            <TextField label="Password" type="password" value={data.password} onChange={(password) => setData('password', password)} error={errors.password} autoComplete="new-password" />
            <TextField
              label="Confirm password"
              type="password"
              value={data.password_confirmation}
              onChange={(password_confirmation) => setData('password_confirmation', password_confirmation)}
              autoComplete="new-password"
            />
            <Button submit variant="primary" loading={processing}>
              Create account
            </Button>
            <Text as="p" variant="bodySm">
              Already have an account? <Link href="/login">Sign in</Link>.
            </Text>
          </FormLayout>
        </form>
      </Card>
    </Page>
  );
}
