import './theme/brand.css';
import './theme/motion.css';
import '@shopify/polaris/build/esm/styles.css';
import 'leaflet/dist/leaflet.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { AppLayout } from '@/Layouts/AppLayout';

createInertiaApp({
  resolve: (name) => {
    const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });
    const page = pages[`./Pages/${name}.jsx`];

    if (!page) {
      throw new Error(`Inertia page not found: ${name}`);
    }

    // Persistent layout (D15): every page is wrapped unless it opts out.
    page.default.layout = page.default.layout || ((page) => <AppLayout>{page}</AppLayout>);

    return page;
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
