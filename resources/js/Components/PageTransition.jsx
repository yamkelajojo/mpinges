import { usePage } from '@inertiajs/react';

// Inertia continuity (D14): the layout shell persists while the page body
// arrives with one restrained motion. Keying on the URL retriggers it for
// same-component visits without remounting the layout.
export function PageTransition({ children }) {
  const { url } = usePage();

  return (
    <div key={url} className="mp-page-body">
      {children}
    </div>
  );
}
