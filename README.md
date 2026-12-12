# Mpinge's Fashion Boutique

Online clothing boutique (mostly women's, all types) — Laravel (backend) + React/Inertia (frontend) built on **Shopify Polaris** UI, with encrypted per-order chat, Stripe payments, and a PEP/Pax delivery adapter.

> **Planning & decisions live in [`PLAN.md`](./PLAN.md)** — it holds the full architecture, the 4 roles, the data model, the design system, the UX flows, and the complete test plan.

## Stack
- **Backend:** Laravel 11, Breeze + Spatie Permission + Sanctum, Redis, Reverb, Cashier (Stripe), SQLite.
- **Frontend:** React + Inertia.js, persistent layouts, Zustand, Shopify Polaris (no custom components), Josefin Sans.
- **UX:** grind-me'd in `PLAN.md` (Rounds 1–4). Tests-first.

## Quickstart (requires PHP + Composer + Node)
```bash
composer install
cp .env.example .env && php artisan key:generate
npm install
php artisan migrate --seed        # seeds the 4 roles
php artisan test                  # Pest backend suite
npm test                          # Vitest frontend suite (runs green in Node-only envs too)
```

## Layout
- `app/Models`, `app/Services/**` — domain + delivery/encryption/maps services.
- `database/migrations|factories|seeders` — schema & test data.
- `routes/web.php`, `routes/api.php` — storefront + API contracts.
- `tests/Feature/**` — Pest feature tests (mapped to `PLAN.md` §16).
- `resources/js/**` — Inertia app, Zustand store, lib helpers, Vitest tests.
- `reference/`, `skills/` — cloned Shopify/Polaris/Matt-Pocock references for close use (gitignored).

## Notes
- The sandbox that authored this repo cannot run PHP/Laravel (no PHP/Composer, Packagist blocked), so backend tests are written but executed in a PHP environment. The frontend Vitest suite runs green in any Node env.
- PEP/Pax delivery uses an **adapter** (`MockAdapter` now, `PepAdapter` pluggable later) — see `config/delivery.php`.
