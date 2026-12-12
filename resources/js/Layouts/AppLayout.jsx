import en from '@shopify/polaris/locales/en.json';
import { AppProvider, Frame, TopBar, Text, Button, Box } from '@shopify/polaris';
import { Link, router, usePage } from '@inertiajs/react';
import { PageTransition } from '@/Components/PageTransition';

// Persistent layout (D15) — wraps every storefront page so the header and
// scroll position persist across Inertia navigations.
export function AppLayout({ children }) {
  const { auth, cartCount = 0 } = usePage().props;
  const user = auth?.user;

  const initials = user?.name
    ? user.name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase()
    : 'G';

  return (
    <AppProvider i18n={en}>
      <Frame
        topBar={
          <TopBar
            contextControl={
              <Link href="/">
                <Text as="span" variant="headingMd">
                  Mpinge&rsquo;s
                </Text>
              </Link>
            }
            secondaryMenu={
              <Link href="/cart">
                <span key={cartCount} className="mp-cart-feedback">
                  <Button>Cart ({cartCount})</Button>
                </span>
              </Link>
            }
            userMenu={
              <TopBar.UserMenu
                name={user?.name ?? 'Guest'}
                initials={initials}
                actions={[
                  {
                    items: user
                      ? [
                          { content: 'My orders', url: '/account/orders' },
                          ...(user.role !== 'customer' ? [{ content: 'Admin', url: '/admin' }] : []),
                          { content: 'Log out', onAction: () => router.post('/logout') },
                        ]
                      : [
                          { content: 'Log in', url: '/login' },
                          { content: 'Create account', url: '/register' },
                        ],
                  },
                ]}
              />
            }
          />
        }
      >
        <Box padding="400">
          <PageTransition>{children}</PageTransition>
        </Box>
      </Frame>
    </AppProvider>
  );
}

export default AppLayout;
