# Mpinge's Fashion Boutique — Build Plan

> **Status:** IMPLEMENTED MVP (storefront, cart, checkout, mock/real payments, orders, delivery adapter, geocoding, encrypted chat with polling fallback, dispute refunds, notifications, role-scoped admin). See §18 for the implementation update.
> **Method:** Matt Pocock `grill-me` / `grilling` interview — rounds of the *frontier*, each question with a recommended answer (`➡️`). The doc is updated live as decisions are settled.
> **Reference material cloned into this repo:**
> - `skills/mattpocock/` — Matt Pocock skills (incl. `grill-me`, `grilling`, `grill-with-docs`).
> - `reference/shopify-toolkit/` — official `Shopify/Shopify-AI-Toolkit` (`shopify` skill + API/theme refs).
> - `reference/shopify-theme-skill/` — production Shopify storefront/theme skill.
> - `reference/polaris/` — Shopify **Polaris** UI source (the actual component library + tokens we will use).

---

## 0. TL;DR

A mobile-first online clothing boutique (mostly women's, all types) with a Laravel backend, a React + Inertia frontend built **exclusively from Shopify Polaris components** (no custom components), Redis for speed, Stripe for payments, PEP/Pax for delivery, and an encrypted per-order chat between customer and seller. Four roles: **Customer, Seller/Owner (admin), Supervisor, Developer**.

---

## 1. Vision & Product Context

- **Name:** Mpinge's Fashion Boutique.
- **What:** Online store for clothing. Mostly women's, but all types (men, kids, unisex, accessories) are welcome.
- **Flow:** Customer browses → orders with a delivery address → Seller prepares the parcel → Seller hands it to **PEP/Pax** delivery using the customer's address → Customer tracked/delivered.
- **Tone:** Subtle, darkish, toned-down pink brand (see §6). Light typography, **no bold text** (use weight 300/400 + color/spacing for hierarchy).
- **Primary surface:** Mobile, but admin/supervisor dashboards also need a usable desktop view.

---

## 2. Roles & Access Model

| Role | Who | Capabilities | Dashboard |
|------|-----|--------------|-----------|
| **Customer** | Shopper | Browse, cart, checkout (Stripe), track order, chat on order, raise dispute (placeholder) | Storefront + "My Account" |
| **Seller / Owner** | The business owner | Full admin: catalog, orders, fulfillments, deliveries, staff (supervisor), payouts, settings | **Admin dashboard** (full) |
| **Supervisor** | Hired by owner | Operates orders/fulfillment/delivery + chat, **less** access than owner (no payouts/settings/staff mgmt) | **Supervisor dashboard** (restricted) |
| **Developer** | "Mostly in control of everything" | Full system/infra/dev access; handles developer responsibilities | Admin + dev tooling |

- Access enforced server-side (Laravel policies + permission package), never only in the UI.
- Seller = Owner (single merchant for Stripe).

---

## 3. Tech Stack (proposed)

| Layer | Choice | Notes / Open item |
|-------|--------|-------------------|
| Backend | **Laravel** (latest) | Use first-party modules: Auth, Sanctum, Queues, Notifications, Broadcasting (Reverb), Cache, Events, Mail, Cashier (Stripe). |
| Auth / RBAC | **Laravel Breeze** (Inertia+React) + **Spatie Permission** + **Sanctum** | 4 roles (Customer, Seller/Owner, Supervisor, Developer); server-enforced policies. **D3 settled.** |
| DB | **SQLite** | As requested. Redis used for cache/queue/sessions/broadcast. |
| Cache / Speed | **Redis** | Cache, queue worker, sessions, Reverb pub/sub. |
| Frontend | **React** + **Inertia.js** | Server-driven routing, persistent layouts. |
| State | **Zustand** (React) | **D1 settled:** Pinia dropped (Vue-only); Inertia drives routing, Zustand holds client state. |
| UI | **Shopify Polaris** (from `reference/polaris`) | **No custom components** — Polaris primitives only, themed via Polaris semantic tokens. Polaris or Feather icons (never Lucide). **D2 settled:** keep Polaris defaults for now; light-weight override tracked for later. |
| Realtime | **Laravel Reverb** (WebSocket) | Powers encrypted chat + live order/delivery updates. |
| Payments | **Stripe** via **Laravel Cashier** | Standard single-merchant (owner = seller). **D4 settled.** |
| Maps | **OpenStreetMap** (Leaflet/OSM tiles) + "Open in Google Maps" deep link | Free, no API key. |
| Typeface | **Josefin Sans** (light) → fallback **ALTA** | Load 300/400; avoid 700. |
| Other langs | C/C++/Python **only if** clearly better for a specific job | e.g. crypto/ML later; not pre-added. |

---

## 4. Architecture (high level)

```
Browser (React + Inertia + Polaris)
        │  Inertia requests (X-Inertia)
        ▼
Laravel (routes → controllers → policies/permissions → services)
        ├─ SQLite (data)            ├─ Redis (cache/queue/sessions)
        ├─ Reverb (WS: chat, live)  ├─ Stripe (Cashier)
        └─ PEP/Pax adapter (delivery, see §7)
```

- **Persistent layouts** via Inertia (storefront layout, admin layout, supervisor layout) for fast nav + preserved scroll/state.
- **No custom UI components** — every control is a Polaris primitive styled via Polaris design tokens themed to our pink.
- Admin + Supervisor dashboards are Polaris "admin" surfaces with role-scoped navigation.

---

## 5. Data Model (inspired by fakestoreapi, extended for apparel)

`fakestoreapi` product shape we take inspiration from:
`{ id, title, price, description, category, image, rating: { rate, count } }`.

Extended boutique model:

- **Product**: `title, slug, description, category (women/men/kids/unisex/accessories), subcategory, base_price, images[], rating, material, brand, season, status`.
- **Variant** (size × color): `sku, size, color{name,hex}, price, stock, image`.
  - Sizes: `XS, S, M, L, XL, XXL` (+ numeric where relevant).
  - Colors: name + hex.
- **Customer/User**: `name, email, phone, addresses[], role`.
- **Address**: `line1, line2, city, state/region, postal, country, lat?, lng?` (geocoded for map).
- **Order**: `customer_id, items[variant,qty,unit_price], subtotal, shipping, total, status[pending→paid→processing→shipped→delivered→cancelled], delivery_address, pep_reference, tracking_status, created_at`.
- **Delivery** (PEP/Pax): `order_id, adapter, reference, status_updates[],label_url?, estimated_delivery`.
- **ChatMessage** (per order): `order_id, sender_role, ciphertext, iv, created_at` (encrypted at rest).
- **Dispute** (placeholder): `order_id, reason, status[open→review→resolved], notes`.
- **Payment** (Cashier): `order_id, stripe_id, amount, status, method`.

---

## 6. Design System & Brand (Shopify UI, strict)

- **Component source:** Shopify **Polaris** only (`reference/polaris`). No hand-rolled components.
- **Semantic tokens:** Mirror Shopify's semantic token names (`--p-color-*`, `--p-space-*`, `--p-text-*`, etc.); re-theme the color tokens to our brand. "Follow everything SHOPIFY, every semantic token."
- **Brand color:** Pink. Two candidate sources:
  - The pink in the attached image(s) (I cannot see images — needs your confirmation), **or**
  - `#DA1884` (you specified). Note: `#DA1884` is fairly saturated; you also asked for a *subtle, darkish* pink. Proposal: adopt `#DA1884` as the base brand token but apply it at restrained weights/opacity to honor the "subtle" preference. (Open Decision D6.)
- **Icons:** Polaris icon set or **Feather** — **never Lucide**.
- **Typeface:** **Josefin Sans**, weights 300/400 only (light). Fallback **ALTA**.
- **No bold text:** Globally cap `font-weight` at 400; use color, spacing, and size for hierarchy instead of weight. (Tension with Polaris defaults → resolved via token/weight override. Open Decision D2.)
- **Maps:** OSM embed (Leaflet + OSM tiles, free) + a button that opens Google Maps (web/app) for turn-by-turn.

---

## 7. Delivery — PEP / Pax

- Seller receives online order with the customer's delivery address, then physically takes the parcel to **PEP/Pax** for delivery.
- **Unknown:** whether PEP/Pax exposes an API for label creation / tracking. You are "not 100% sure."
- **Proposed approach:** Build a **Delivery module with an adapter interface** (`ManualAdapter` now; `PepAdapter` later when/if an API exists). Seller enters tracking/status manually; customer sees status updates + map. (Open Decision D5.)

---

## 8. Encrypted Chat (per order)

- Customer ↔ Seller (and Supervisor) can message on an order.
- **Transport:** Laravel Reverb (WebSocket) for realtime.
- **Encryption:** Messages encrypted **at rest** (AES-256-GCM, per-conversation key); TLS in transit. True end-to-end optional later. (Open Decision D7.)
- UI: Polaris `Chat`/`Message` primitives inside the order view.

---

## 9. Payments — Stripe

- **Laravel Cashier (Stripe)**. Standard single-merchant account (owner = seller; no Stripe Connect needed unless you later onboard other sellers).
- Checkout via Stripe Checkout / Elements; webhooks update `Order.status` to `paid`.
- Stored as `Payment` records linked to `Order`.

---

## 10. Disputes

- `Dispute` entity with customer open → seller review → resolved, and an admin disputes centre.
- Resolutions are real: full refund, partial refund (guarded by the remaining paid amount), or rejection. Refund amount/reference are stored on the dispute and the order payment.
- Refunds go through the `PaymentGateway` seam (Stripe when configured, local mock otherwise).

---

## 11. Multi-language & "other languages"

- Primary: PHP (Laravel) + JS/TS (React). 
- C/C++/Python permitted **only** where clearly superior (e.g., a future recommendation model in Python, or a native crypto/imaging routine). Not pre-added.

---

## 12. Reference material location (for close reference)

- `skills/mattpocock/` — interview/engineering skills.
- `reference/shopify-toolkit/skills/shopify/SKILL.md` — official Shopify skill (API, theme, Polaris, Functions).
- `reference/shopify-theme-skill/skills/shopify-custom-skill/` — storefront engineering rules.
- `reference/polaris/` — Polaris components, tokens, icons, examples.

---

## 13. Open Decisions — Grilling Log

> Updated as the `grilling` interview progresses. Each row = a branch of the design tree; settled when answered.

| ID | Decision | Resolved answer | Status |
|----|----------|-----------------|--------|
| **D1** | Frontend state mgmt: Pinia is Vue-only but frontend is React | **Zustand** (React kept; Pinia dropped) | ✅ Round 1 |
| **D2** | "No bold" vs Shopify/Polaris bold defaults | **Keep Polaris as-is for now**; light-weight override tracked for later | ✅ Round 1 |
| **D3** | Auth + RBAC package | **Breeze + Spatie Permission + Sanctum** | ✅ Round 1 |
| **D4** | Stripe mode | **Cashier, standard single-merchant** | ✅ Round 1 |
| **D5** | PEP/Pax delivery integration | **Adapter interface + MockAdapter now** (simulated), pluggable `PepAdapter` at deploy | ✅ Round 1 |
| **D6** | Brand pink source/tone | **`#DA1884` adopted, applied subtly** | ✅ Round 1 |
| **D7** | Encrypted chat transport | **Reverb + AES-256-GCM at rest + TLS** (E2E optional later) | ✅ Round 2 |
| **D8** | Maps implementation | **Leaflet + OSM tiles + Google Maps deep link** | ✅ Round 2 |
| **D9** | SQLite at scale / Redis scope | **SQLite + Redis** (cache/queue/sessions/broadcast); Postgres noted for prod | ✅ Round 2 |
| **D10** | Product/variant data model | **Variant = size×color**; flexible attributes in JSON | ✅ Round 2 |
| **D11** | Multi-language policy | **Other langs only when a job clearly needs it** | ✅ Round 2 |
| **D12** | Google Docs / Supabase connectors | **Supabase revisited later; Google Docs not mirrored now**; PLAN.md stays in repo | ✅ Round 2 |
| **D13** | Confirm "no coding yet" until plan signed off | **Architecture/stack signed off**; UX branch opened after as Round 3 | ✅ Signed off (architecture) |
| **D14** | UI transitions & motion | Polaris has motion tokens + component transitions, but **no app-wide route transitions** → add a subtle motion layer themed to Polaris tokens | ✅ Round 3 |
| **D15** | Customer storefront journey | Home → Catalog/Collection → Product → Cart → Checkout → Account/Orders → Track | ✅ Round 3 |
| **D16** | Checkout shape | Streamlined: Cart → address+delivery → Stripe payment → confirmation (guest optional) | ✅ Round 3 |
| **D17** | Auth / onboarding UX | Email+password (Breeze); optional guest checkout; OTP/social later | ✅ Round 3 |
| **D18** | Order tracking / delivery UX | Status timeline (Polaris Steps) + OSM map + PEP reference | ✅ Round 3 |
| **D19** | Chat UX (per order) | In-order thread + message center; encrypted; pre-ship Qs + post-order | ✅ Round 3 |
| **D20** | Admin (Seller) & Supervisor flows | **One Polaris admin, role-scoped nav**; Seller full; Supervisor limited to orders/delivery/chat (no payouts/settings/staff) | ✅ Round 4 |
| **D21** | Disputes UX | **Per-order dispute → Seller resolves** (refund/partial/reject); Open→Review→Resolved; refunds recorded on payment | ✅ Round 4 |
| **D22** | Notifications | **Email + in-app (Reverb)**, per-event, for order/payment/ship/deliver/chat/dispute | ✅ Round 4 |
| **D23** | Testing strategy (tests-first) | **Test suite authored as source** (9 Pest backend + 4 Vitest frontend, mapped to §16); build to pass | ✅ Green (backend 29 passed, frontend 8 passed) |

### Decisions Log
- **Round 1 (settled):** D1 Zustand · D2 keep Polaris defaults (defer weight override) · D3 Breeze+Spatie+Sanctum · D4 Cashier single-merchant · D5 delivery adapter + MockAdapter (easy plug-in later) · D6 `#DA1884` subtle.
- **Round 2 (settled):** D7 Reverb+AES at rest+TLS · D8 Leaflet+OSM+GMaps link · D9 SQLite+Redis (Postgres noted) · D10 Variant=size×color + JSON attrs · D11 other langs on-demand · D12 Supabase later, no connector now.
- **Round 3 (settled):** D14 subtle motion layer (Polaris tokens) · D15 Shopify-like journey · D16 streamlined checkout + guest · D17 email/password (OTP later) · D18 status timeline + OSM map + PEP ref · D19 per-order chat + Message center.
- **Round 4 (settled):** D20 one Polaris admin, role-scoped nav (Supervisor = orders/delivery/chat) · D21 per-order dispute → resolve (placeholder) · D22 email + in-app per-event notifications.
- **Test suite implemented:** 9 Pest backend feature tests + 4 Vitest frontend tests from §16. Verified locally: **backend 29 passed (54 assertions)**, **frontend 8 passed (4 files)**. Two bugs caught & fixed while writing tests: terminal-status guard in `nextStatus`/`MockAdapter.advance`, and OSM coordinate formatting in the maps test.

---

## 14. Next step

**Build phase underway.** All user journeys are settled across Rounds 1–4 and the test suite is green. The MVP now runs locally with the storefront, cart, guest/account checkout, order pipeline, mock delivery adapter, encrypted chat, disputes, notifications, and role-scoped admin. Remaining integration work is listed in §18.

---

## 15. Consolidated Plan (sign-off summary)

**Product:** Mpinge's Fashion Boutique — mobile-first online clothing store (mostly women's, all types). Customer orders → Seller fulfills → hands parcel to PEP/Pax using the customer's address → tracked/delivered.

**Roles (4):** Customer · Seller/Owner (full admin) · Supervisor (restricted admin) · Developer (full system). Server-enforced via Spatie permissions.

**Stack:**
- Backend: **Laravel** (Breeze + Spatie Permission + Sanctum; Queues, Notifications, Broadcasting/Reverb, Cache, Cashier).
- DB: **SQLite**; speed layer **Redis** (cache/queue/sessions/broadcast); Postgres noted for production.
- Frontend: **React + Inertia.js**, **persistent layouts**, client state **Zustand**.
- UI: **Shopify Polaris only** (cloned to `reference/polaris`), no custom components, Shopify semantic tokens, Polaris/Feather icons (no Lucide), **Josefin Sans** light (ALTA fallback). Brand **`#DA1884`** applied subtly.
- Realtime/PM: **Laravel Reverb**; per-order **encrypted chat** (AES-256-GCM at rest + TLS).
- Payments: **Stripe via Laravel Cashier** (single merchant).
- Delivery: **Adapter pattern** — `MockAdapter` (simulated) now, pluggable `PepAdapter` at deploy.
- Maps: **Leaflet + OpenStreetMap** + "Open in Google Maps" deep link.
- Data: Product → **Variants (size × color)** with SKU/price/stock; attributes JSON. Disputes = placeholder.
- Motion: Polaris motion tokens + component transitions; add a subtle app-wide motion layer themed to Polaris tokens (Round 3, D14).

**Reference material in repo:** `skills/mattpocock/` (grill-me/grilling etc.), `reference/shopify-toolkit/`, `reference/shopify-theme-skill/`, `reference/polaris/`.

**Out of scope / deferred:** PEP API integration (until availability known), true E2E chat encryption, weight-≤400 Polaris override, Supabase/Google-Docs connectors, C/C++/Python (on-demand only), full dispute workflow, **UX flows (being grilled in Round 3 before any tests/code)**.

**Status:** Architecture **signed off**; **UX/user-flow grilling complete (Rounds 1–4)**; **test suite green** (D23); **MVP feature code implemented**. Remaining integrations are tracked in §18.

---

## 16. Testing strategy (tests-first)

Per your instruction, implementation is **tests-first**: UX flows are now settled (Rounds 1–4). We write the test suite from these requirements, then build to make it pass.

**Bootstrap (prerequisite, not feature code):** stand up the Laravel + Inertia/React + Polaris project skeleton and the test harness (Pest for backend, Vitest + RTL for frontend). No feature logic until tests exist.

### Backend — Pest feature/acceptance tests
- **Auth & roles (D3, D17, D20):** registration/login (Breeze); 4 roles seeded; Spatie permission gates — Customer/Supervisor/Seller/Developer each can/cannot hit their routes; supervisor blocked from payouts/settings/staff.
- **Catalog & variants (D10):** product CRUD; variant = size×color with SKU/price/stock; JSON attributes; out-of-stock handling.
- **Cart & checkout (D15, D16):** add variant to cart; guest vs authenticated; address + delivery capture; Stripe Cashier Checkout/Elements; webhook marks order `paid`; totals math.
- **Orders pipeline (D18, D20):** status transitions Paid→Processing→Shipped→Out for delivery→Delivered→Cancelled; seller fulfillment action creates PEP handoff/reference.
- **Delivery adapter (D5):** `MockAdapter` simulates status progression; `PepAdapter` interface present and pluggable; seller can enter tracking manually.
- **Encrypted chat (D7, D19):** per-order thread; messages stored encrypted at rest (AES-256-GCM) and decryptable; only order participants + seller/supervisor can read; Reverb broadcast fired.
- **Disputes (D21):** customer opens dispute on order; status Open→Review→Resolved; seller resolve actions.
- **Maps (D8):** address geocodes; OSM embed data + Google Maps deep-link URL built correctly.
- **Notifications (D22):** email + in-app events fired for order/payment/ship/deliver/chat/dispute.

### Frontend — Vitest + RTL (+ Playwright e2e)
- **Storefront flow (D15):** Home → Collection (filter by size/color) → Product (variant select) → Cart → Checkout renders; persistent layout preserved across navigation.
- **Checkout (D16):** streamlined steps; guest checkout path; Stripe element mounts.
- **Tracking (D18):** order timeline (Polaris Steps) + OSM map + PEP reference render from order state.
- **Chat (D19):** per-order thread + Message center; send/receive (encrypted payload) via Reverb.
- **Admin (D20):** role-scoped nav — supervisor sees only orders/delivery/chat; payouts/settings/staff hidden/blocked.
- **Motion (D14):** transitions present and themed to Polaris tokens; no jank (light assertions).

### How to run (after `composer install` + `npm install`)
- **Backend:** `php artisan test` (Pest) — needs PHP 8.2+, Composer, Packagist access.
- **Frontend:** `npm test` (Vitest) — runs in any Node environment; **verified green (8/8) in this sandbox**.

**Status:** the scaffolding, feature endpoints, and test suite are implemented. Backend: `php artisan test` → 29 passed. Frontend: `npm run test:run` → 8 passed. Browser E2E verified storefront → cart → checkout → webhook → fulfilment, plus supervisor 403 on seller-only surfaces.

**Gate:** no production code is "done" until its tests pass.

---

## 17. Environment notes (sandbox)

- Current workspace has **Node 22 + npm 10** (npm registry reachable) and **GitHub** reachable.
- It does **not** have **PHP/Composer** installed, and **Packagist (repo.packagist.org) is unreachable** from this sandbox.
- Consequence: Laravel/PHP dependencies cannot be installed or executed here. The test suite and feature code are authored as **source** and must be installed/run in an environment with PHP + Composer + Packagist access (local machine / CI).
- Frontend JS tooling (React/Inertia/Polaris) *could* install via npm here, but full Inertia dev needs the Laravel backend, so end-to-end runs also wait for a PHP-capable environment.

---

## 18. Implementation update

### Done
- **Runnable Laravel 11 app:** bootstrap, config, providers, storage, public entrypoint, Inertia root view, Vite manifest.
- **Domain:** products/variants, carts/items, orders/items, deliveries, payments, encrypted chat messages, disputes, in-app notifications.
- **Storefront:** home, shop, product detail, cart, guest/account checkout, confirmation, account orders, order detail with timeline/map/chat/disputes.
- **Admin:** dashboard, role-scoped nav, orders, delivery, chat, disputes (refund/partial/reject), catalog (full product editor, variant CRUD, image URLs, archive), payout/settings/staff placeholders.
- **Auth/RBAC:** login, register, logout, Spatie roles (`customer`, `supervisor`, `seller`, `developer`), server-side route gates.
- **Payments:** Stripe Checkout when keys + SDK exist; signed webhook handling; a local mock gateway that completes checkout and refunds without credentials; `STRIPE_MOCK` override.
- **Delivery:** adapter interface, `MockAdapter` status progression, `PepAdapter` placeholder, manual tracking update. PEP/Pax is out of scope by product decision.
- **Geocoding:** `Geocoder` seam with a deterministic offline mock and OpenStreetMap Nominatim; saved and checkout addresses are geocoded when coordinates are missing.
- **Disputes:** open → review → resolved, with full refund, partial refund (remaining-balance guard), or rejection; refund reference and amount recorded on the payment; seller/developer-only resolution.
- **Chat:** AES-256-GCM at rest, per-order thread, private-channel broadcast event, Echo/Reverb client subscription, channel authorization, and polling fallback when Reverb is not configured.
- **Notifications:** in-app rows plus email on order status changes.
- **Design:** Polaris 13.9.5 + semantic-token brand overrides, `#DA1884` applied subtly, Josefin Sans, no bold.

### Verified
- `php artisan test` → **55 passed (151 assertions)**.
- `npm run test:run` → **12 passed (6 files)**.
- `npm run build` → production bundle succeeds.
- `php artisan migrate:fresh --seed` → all migrations + demo data.
- Headless Chrome E2E → storefront, mock checkout (paid), geocoded delivery, customer dispute, seller full refund, supervisor read-only disputes, catalog edit + variant add + archive modal.

### Still open
- Real Stripe and Reverb credentials/servers for production; the mock gateway and polling fallback cover local development.
- Redis speed layer (D9) is configured in the plan but not running locally: no phpredis extension, no predis package, and no Redis server. The app runs on database/log drivers.
- True end-to-end chat encryption (currently at-rest encryption + TLS; E2E is optional per D7).
- Polaris font-weight ≤400 override is token-level only; audit all components.
- Playwright suite committed to the repo (the E2E runs were external verification scripts).
