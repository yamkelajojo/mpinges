# Mpinge's Fashion Boutique

Online clothing boutique (mostly women's, all types) — Laravel 11 + React/Inertia on Shopify **Polaris 13**, with encrypted per-order chat, Stripe Checkout/webhooks, and a PEP/Pax delivery adapter.

> **Planning & decisions live in [`PLAN.md`](./PLAN.md)** — architecture, 4 roles, data model, design system, UX flows, test strategy, and the implementation update (§18).

## Stack
- **Backend:** Laravel 11, Sanctum, Spatie Permission, Inertia, Cashier/Stripe, Reverb-ready broadcasting, SQLite (Redis optional for production).
- **Frontend:** React + Inertia, persistent layouts, Zustand, Shopify Polaris 13.9.5, Josefin Sans.
- **Testing:** Pest (backend), Vitest + React Testing Library (frontend).

## Quickstart
Requires PHP 8.2+, Composer, Node 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan migrate --seed
php artisan serve
npm run dev
```

Open http://localhost:8000.

### Demo accounts (seeded)
All use password `password`:
- `seller@mpinge.test` — owner, full admin
- `supervisor@mpinge.test` — orders/delivery/chat only
- `developer@mpinge.test` — full admin
- `customer@mpinge.test` — customer

## Tests
```bash
php artisan test       # 29 passed
npm run test:run       # 8 passed
npm run build          # production bundle
```

## Layout
- `app/Models`, `app/Services/**` — domain, delivery, encryption, maps.
- `app/Http/Controllers/**` — storefront, account, admin, auth, webhooks.
- `database/migrations|factories|seeders` — schema, demo data, 4 roles.
- `routes/web.php`, `routes/api.php` — Inertia + JSON contracts.
- `tests/Feature/**`, `resources/js/tests/**` — Pest and Vitest suites.
- `resources/js/**` — Inertia app, Polaris pages/components, Zustand store.

## Integrations
- **Stripe:** set `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`. Without keys, checkout creates a pending order and the seller can reconcile manually.
- **Delivery:** `DELIVERY_ADAPTER=mock` today; `PepAdapter` is the pluggable placeholder.
- **Realtime:** `ChatMessageSent` implements `ShouldBroadcast`; `REVERB_*` env values configure the private order channel.
