import { useForm, Link } from '@inertiajs/react';
import { Page, Card, FormLayout, TextField, Button, Checkbox, BlockStack, Text } from '@shopify/polaris';

export default function Login() {
  const { data, setData, post, processing, errors } = useForm({
    email: '',
    password: '',
    remember: false,
  });

  function submit(event) {
    event.preventDefault();
    post('/login');
  }

  return (
    <Page title="Welcome back" narrowWidth>
      <Card>
        <form onSubmit={submit}>
          <FormLayout>
            <BlockStack gap="200">
              <Text as="p" variant="bodyMd">
                Sign in to track orders, chat with the boutique, and check out faster.
              </Text>
            </BlockStack>
            <TextField
              label="Email"
              type="email"
              value={data.email}
              onChange={(email) => setData('email', email)}
              error={errors.email}
              autoComplete="email"
            />
            <TextField
              label="Password"
              type="password"
              value={data.password}
              onChange={(password) => setData('password', password)}
              error={errors.password}
              autoComplete="current-password"
            />
            <Checkbox
              label="Remember me"
              checked={data.remember}
              onChange={(remember) => setData('remember', remember)}
            />
            <Button submit variant="primary" loading={processing}>
              Sign in
            </Button>
            <Text as="p" variant="bodySm">
              New here? <Link href="/register">Create an account</Link>.
            </Text>
          </FormLayout>
        </form>
      </Card>
    </Page>
  );
}
