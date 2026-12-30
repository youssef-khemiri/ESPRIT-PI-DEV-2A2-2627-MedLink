<<<<<<< HEAD
# ESPRIT-PI-DEV-2A2-2627-MedLink
Projet Web – 2A, année universitaire 2026-2027
=======
# Marketplace – MedLink

A PHP/MySQL marketplace module for medical equipment: a public catalogue with
search and filters, a session cart with promo codes and a full price calculator,
a transactional checkout, customer order history, product reviews, and FPDF
invoices.

This project was developed as part of the **PIDEV – 2nd Year Engineering
Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Business Rules](#business-rules)
- [Database](#database)
- [Routes](#routes)
- [Accès par rôle](#accès-par-rôle)
- [À remplacer au merge (module utilisateur)](#à-remplacer-au-merge-module-utilisateur)
- [Getting Started](#getting-started)
  - [Prerequisites](#prerequisites)
  - [Installation](#installation)
  - [Demo Data](#demo-data)
- [Usage](#usage)
- [Security Notes and Limitations](#security-notes-and-limitations)
- [Contributing](#contributing)
- [License](#license)
- [Acknowledgments](#acknowledgments)

## Overview

Marketplace is a self-contained module built on a small hand-written MVC stack —
no framework, no Composer, no JavaScript build step. It covers the full purchase
lifecycle of medical equipment:

- **Storefront** customers land on a rich homepage (categories, newest, top-rated & best-selling highlights, promo codes, AI assistant quick-launch), browse and filter the catalogue, open a product page (image/video gallery & reviews), manage a session cart, apply promo codes, check out, follow orders and download PDF invoices.
- **Back-office administrators** manage products (1 to 5 media files), monitor period-filtered KPIs with comparison trends and 6 Chart.js analytics charts, low stock alerts, orders (forward status transitions & cancellation stock restoration), reviews and invoices.
- **The user module** (`ESPRIT-PI-DEV-2A2-2627-MedLink`) remains the single source
  of identity. Marketplace owns no user entity, user model or user table: it only
  reads the user id through four integration functions and stores display
  snapshots (customer name/e-mail, review author) on its own rows.

The problem it solves is keeping a small medical-equipment shop operational
without a heavyweight e-commerce platform: one catalogue, one cart, one order
book, one invoice trail, and one review system, all on plain PHP and MySQL.

## Features

### Storefront

- **Landing page (`?page=accueil`)**: hero with search & AI assistant shortcut, active category cards with product counts, newest arrivals, top-rated products, best-selling products, shipping/billing benefits banner, active promo codes banner, and 3-step purchase guide.
- **Catalogue** with responsive cards, product images, average rating and stock
  state.
- **Search and filters**: keyword on name/description, category, minimum and
  maximum price, availability only, and sorting by newest, price or rating.
- **Pagination** (9 products per page) driven by the `p` query parameter.
- **Product detail page** with description, price, stock, rating summary, review
  list and an add-to-cart form.
- **Product management (Back Office)**: create, edit and delete listings with per-field validation (price up to `9 999 999,999 TND`).
- **Multi-media upload**: 1 to 5 files per listing — images (`JPG`, `JPEG`, `PNG`, `WebP`, `GIF`, 5 MB max) and videos (`MP4`, `WebM`, 20 MB max) — validated via `finfo` and stored under `Views/assets/uploads/produits/`.

### Cart and checkout

- **Session cart** stored as `$_SESSION['panier'] = [id_produit => quantité]`.
- **Stock-aware operations**: adding or updating a quantity is clamped to the
  available stock; empty or deleted products are dropped from the cart.
- **Price calculator**: subtotal, percentage discount, HT total, 19 % VAT,
  delivery fee and TTC total.
- **Promo codes** stored in `code_promo`, with an active flag and a percentage.
- **Transactional checkout**: row locks on products, price snapshot, order and
  line inserts, stock decrement, invoice creation, then commit — or full
  rollback on any failure.
- **Order history** scoped to the logged-in customer, with status and date
  filters, plus an order detail page with its lines and invoice link.
- **Invoices** generated on demand as PDF by FPDF, with MedLink header, customer
  information, line items, HT/TVA/TTC totals, invoice number and date.

### Reviews

- **One review per customer and per product**, enforced by a unique key and by
  the controller.
- **Rating 1–5** and a required comment of at most 1 000 characters.
- **Ownership rules**: a customer may edit or delete only their own review; a
  manager may delete any review from the back office.

### Back office

- **Analytics dashboard (`?page=dashboard`)**: period selector (`7j`, `30j`, `90j`, `12m`, `tout`), 8 KPI cards with equal-length previous-period trend comparisons (excluding cancelled orders from revenue/valid order metrics), 6 local Chart.js charts (revenue & orders time-series, orders by status, category sales, top 5 products, rating distribution, stock health), and 4 compact activity/alert tables.
- **Products**: table with stock value, low-stock alerts, category filter,
  edit/delete actions.
- **Orders**: list with status filter, detail page, status workflow and delete
  (lines and invoice cascade).
- **Reviews**: moderation table with product, author, rating and date.
- **Invoices**: list, PDF download and “regenerate” action that re-syncs the
  stored totals from the order.

## Tech Stack

### Frontend

- **HTML5** rendered by plain PHP templates — no client-side framework.
- **CSS3** split into three hand-written layers: `tokens.css` (brand tokens
  shared by both interfaces), `style.css` (Front Office) and
  `backoffice.css` (Back Office). Both interfaces share the marble canvas, palette,
  **Plus Jakarta Sans** / **DM Sans** typography and responsive breakpoints.
- **Two shells**: the Front Office uses a collapsible left sidebar; the Back
  Office uses a distinct top-bar navigation. `Views/Shared/header.php` and
  `footer.php` select the shell from the current route.
- **Minimal JavaScript**: Front Office drawer toggle, Back Office nav toggle, multi-media upload preview (`produit-media.js`), chatbot panel (`chatbot.js`), Chart.js 4.4.7 analytics charts (`dashboard-charts.js`, dashboard only), and delegated `data-confirm` prompts.
- **Fonts, images & charts**: Google Fonts (**Plus Jakarta Sans** for headings, **DM Sans** for body) with system fallbacks, shared placeholder (`Views/assets/img/placeholder-product.svg`), local MedLink logo, and Chart.js 4.4.7 UMD vendored locally under `Views/assets/lib/chartjs/`.

### Backend

- **PHP 8.1+** (developed and verified on PHP 8.3).
- **PDO with `pdo_mysql`**, native prepared statements only — no concatenated
  user input, no emulated prepares.
- **MySQL 8** (or MariaDB 10.4+), `utf8mb4` / `utf8mb4_unicode_ci`.
- **FPDF 1.9**, vendored under `Views/assets/lib/fpdf/` — no Composer.
- **Apache** via WAMP, or the PHP built-in server for local development.

## Architecture

The module follows a classic three-layer MVC split with a single entry point.

```
Module-Marketplace/
├── index.php                        front controller, route table and role guard
├── config.php                       PDO connection, constants, chatbot config, session & integration keys
├── db_projet.sql                    single complete schema and sample data
├── README.md
├── Controllers/
│   ├── Front Office/
│   │   ├── ReadAccueil.php          storefront landing page
│   │   ├── ReadProduit.php          catalogue listing and filters
│   │   ├── DetailsProduit.php       product detail and reviews
│   │   ├── ReadPanier.php           cart view and totals
│   │   ├── AddPanier.php            add product to cart
│   │   ├── UpdatePanier.php         update cart quantities
│   │   ├── RemovePanier.php         remove cart line (POST)
│   │   ├── ClearPanier.php          empty cart (POST)
│   │   ├── PromoPanier.php          apply/remove promo code
│   │   ├── CheckoutPanier.php       transactional checkout
│   │   ├── ReadCommande.php         customer order history
│   │   ├── DetailsCommande.php      customer order detail
│   │   ├── CreateAvis.php           publish review
│   │   ├── UpdateAvis.php           edit own review
│   │   ├── DeleteAvis.php           delete own review (POST)
│   │   ├── ReadFacture.php          customer invoice list
│   │   ├── DetailsFacture.php       customer invoice PDF download
│   │   ├── SendMessage.php          chatbot message endpoint (JSON)
│   │   ├── HistoryMessage.php       chatbot history endpoint (JSON)
│   │   ├── UpdateMessage.php        chatbot edit-message endpoint (JSON)
│   │   └── DeleteMessage.php        chatbot delete-message endpoint (JSON)
│   └── Back Office/
│       ├── DashboardMarketplace.php aggregated dashboard indicators
│       ├── ReadProduit.php          product administration table
│       ├── CreateProduit.php        create product with multi-media upload
│       ├── UpdateProduit.php        edit product and media
│       ├── DeleteProduit.php        delete product and media (POST)
│       ├── ReadCommande.php         all orders table
│       ├── DetailsCommande.php      order detail
│       ├── UpdateCommande.php       update order status (POST)
│       ├── DeleteCommande.php       delete order (POST)
│       ├── ReadAvis.php             review moderation table
│       ├── DeleteAvis.php           delete any review (POST)
│       ├── ReadFacture.php          invoice administration table
│       ├── DetailsFacture.php       download any invoice PDF
│       └── RegenerateFacture.php    re-sync invoice totals (POST)
├── Models/
│   ├── Produit.php                  produit SQL + cover resolution
│   ├── ProduitMedia.php             produit_media SQL + multi-media upload/storage
│   ├── Panier.php                   session cart and price calculator
│   ├── Commande.php                 orders + checkout transaction
│   ├── LigneCommande.php            order line SQL
│   ├── Facture.php                  invoice SQL and numbering
│   ├── Avis.php                     review SQL + ownership rules
│   ├── CodePromo.php                promo-code lookup
│   ├── Chatbot.php                  LLM API client
│   └── ChatbotMessage.php           persisted chatbot conversation messages
└── Views/
    ├── assets/
    │   ├── css/tokens.css           shared design tokens
    │   ├── css/style.css            Front Office stylesheet
    │   ├── css/backoffice.css       Back Office stylesheet
    │   ├── css/chatbot.css          chatbot widget stylesheet
    │   ├── js/chatbot.js            chatbot widget interactions
    │   ├── js/dashboard-charts.js   back-office Chart.js initialization
    │   ├── js/produit-media.js      multi-media upload preview & detail gallery
    │   ├── img/                     logo, placeholder and product SVGs
    │   ├── uploads/produits/        uploaded product images and videos
    │   ├── lib/chartjs/             vendored Chart.js 4.4.7 UMD bundle
    │   └── lib/fpdf/                vendored FPDF 1.9 + font metrics
    ├── Front Office/
    │   ├── ReadAccueil.php
    │   ├── ReadProduit.php
    │   ├── DetailsProduit.php
    │   ├── ReadPanier.php
    │   ├── ReadCommande.php
    │   ├── DetailsCommande.php
    │   └── ReadFacture.php
    ├── Back Office/
    │   ├── DashboardMarketplace.php
    │   ├── ReadProduit.php
    │   ├── ManageProduit.php
    │   ├── ReadCommande.php
    │   ├── DetailsCommande.php
    │   ├── ReadAvis.php
    │   └── ReadFacture.php
    └── Shared/
        ├── header.php               layout, navigation, cart badge, login/logout state
        ├── footer.php               footer, scripts and Front Office chatbot widget
        ├── functions.php            display helpers, controller helpers & integration functions
        ├── chatbot.php              floating AI assistant markup
        └── facture_pdf.php          shared FPDF invoice generator
```

**Request flow**

1. Every request enters through `index.php`, the only public entry point.
2. The router reads `page`, `action` and `id`, lowercases and trims them, then
   validates the pair against an explicit route table. Unknown pages or actions
   return **HTTP 404**; the default route is the storefront landing page (`accueil`).
3. The matching controller reads request input, validates it, calls one or more
   models, sets `$pageTitle` / `$currentPage`, then loads a view.
4. Models are the only layer that touches the database.
5. Views render HTML and escape dynamic output through the presentation helpers.

**Routing rules**

```
index.php?page=<entity>&action=<action>&id=<id>
```

`page` defaults to `accueil`, `action` defaults to `index`. There is no dynamic
method dispatch: only the actions declared in the route table are reachable.
Pagination uses `p` (`index.php?page=produit&p=2`) because `page` is reserved by
the router.

**Layer responsibilities**

| Layer | Owns | Must not contain |
|---|---|---|
| `Models/` | SQL, prepared statements, transactions, row mapping | HTML, `$_GET` / `$_POST` |
| `Controllers/` | Request input, validation, redirects, view selection | SQL, HTML |
| `Views/` | HTML, loops, escaping via helpers | Business logic, database calls |
| `config.php` | Credentials, PDO instance, business constants, session and integration settings | Anything else |

**View conventions.** Every controller sets `$pageTitle` and `$currentPage`,
then includes `header.php` → content view → `footer.php`. Views never call a
model directly; they use the pure helpers in `Views/Shared/functions.php`
(`e`, `prix`, `date_fr`, `date_heure_fr`, `etoiles`, `badge_statut`,
`badge_stock`, `image_produit`).

**Scope note.** Marketplace owns no authentication pages (`login`, `logout`, `register`) or `users` table; identity and role enforcement rely on the shared session (`MEDLINKSESSID`) and the integration guard described in [Accès par rôle](#accès-par-rôle). See [Security Notes and Limitations](#security-notes-and-limitations) for deliberate CSRF boundaries.

## Business Rules

| Rule | Value | Where |
|---|---|---|
| VAT | 19 % (`MARKETPLACE_TVA`) | `config.php` |
| Delivery fee | 7,000 TND (`MARKETPLACE_FRAIS_LIVRAISON`) | `config.php` |
| Free delivery | From 150,000 TND HT (`MARKETPLACE_SEUIL_LIVRAISON_GRATUITE`) | `config.php` |
| Low-stock threshold | 5 units (`MARKETPLACE_STOCK_FAIBLE`) | `config.php` |
| Currency | Tunisian Dinar (`MARKETPLACE_DEVISE = 'TND'`) | `config.php` |
| Order statuses & workflow | Forward only (`En attente` → `Confirmée` → `Expédiée` → `Livrée`), or cancellation (`Annulée`) before `Livrée` (restores stock) | `Commande::STATUTS`, `Commande::TRANSITIONS` |
| Order number | `CMD-YYYY-0001`, sequential per year | `Commande::nextNumero()` |
| Invoice number | `FAC-YYYY-0001`, sequential per year | `Facture::nextNumero()` |
| Cart session key | `$_SESSION['panier']` | `Panier` |
| Review length | 1–1 000 characters | `marketplace_validate_avis()` |
| Review uniqueness | one per `(id_produit, id_user)` | `avis` unique key |
| Product media upload | 1–5 files (`JPG/PNG/WebP/GIF` ≤ 5 MB, `MP4/WebM` ≤ 20 MB) | `ProduitMedia::validateAndStoreUploads()` |

**Price calculation**

```
subtotal   = Σ (unit price × quantity)
discount   = subtotal × promo percentage / 100
total HT   = subtotal − discount
VAT        = total HT × 19 %
delivery   = total HT ≥ 150,000 TND ? 0,000 TND : 7,000 TND
total TTC  = total HT + VAT + delivery
```

The calculator lives in `Panier::computeTotals()` and is reused by checkout with
prices re-read and locked inside the transaction, so a price change between the
cart page and the order cannot corrupt the total.

**Checkout transaction**

1. `BEGIN`.
2. Select each product with `FOR UPDATE` and verify its stock.
3. Compute totals from the locked rows and the active promo code.
4. Insert `commande` (`En attente`) and its `ligne_commande` rows with a name and
   price snapshot.
5. Decrement stock with a guarded `UPDATE … WHERE stock >= quantity`.
6. Insert the `facture`.
7. `COMMIT`; on any exception, `ROLLBACK` and show the error on the cart.

## Database

The schema is defined in `db_projet.sql` and is **idempotent**: it can be
imported repeatedly. `CREATE TABLE IF NOT EXISTS` protects existing data,
stored procedures add missing columns/indexes, and a legacy single-product
`commande` table is detected and replaced.

```
produit (1) ────< ligne_commande >──── commande (1) ──── facture (1:1)
    │                                    │
    └────────< avis                     └── client_nom / client_email
                                             (snapshots, no user FK)
                                             id_user = user-module id

code_promo (standalone)
```

| Table | Purpose | Key columns |
|---|---|---|
| `produit` | Catalogue | `id_prod`, `nom_prod`, `description`, `prix`, `stock`, `categorie`, `image`, timestamps |
| `commande` | Orders | `id_cmd`, `numero`, `date_cmd`, `id_user`, `client_nom`, `client_email`, totals, `remise`, `code_promo`, `status` |
| `ligne_commande` | Order lines | `id_ligne`, `id_commande`, `id_produit`, `nom_produit` snapshot, `quantite`, `prix_unitaire` |
| `facture` | Invoices | `id_facture`, `id_commande` (unique), `numero`, `date_emission`, HT/TVA/TTC |
| `avis` | Reviews | `id_avis`, `id_produit`, `id_user`, `auteur_nom` snapshot, `note`, `commentaire`, unique per product/user |
| `produit_media` | Product gallery media | `id_media`, `id_produit`, `chemin`, `type` (`image`/`video`), `ordre`, `created_at` |
| `chatbot_messages` | Persisted AI assistant turns | `id_message`, `id_user`, `id_conversation`, `role` (`user`/`bot`), `contenu`, `created_at`, `edited_at` |
| `code_promo` | Promo codes | `code`, `pourcentage`, `actif` |

**Relations and deletion behaviour**

- `commande.id_user` and `avis.id_user` hold the user-module id but have **no
  foreign key** in this module. They are plain indexed columns.
- `chatbot_messages.id_user` scopes assistant conversations per authenticated user (`NULL` allowed for legacy rows; ignored in queries).
- `produit_media.id_produit → produit.id_prod` (`ON DELETE CASCADE`).
- `ligne_commande.id_commande → commande.id_cmd` (`ON DELETE CASCADE`).
- `ligne_commande.id_produit → produit.id_prod` (`ON DELETE SET NULL`) so an old invoice keeps its product-name snapshot after a catalogue deletion.
- Changing an order status to `Annulée` or deleting a non-delivered/non-cancelled order restores quantities back into `produit.stock` inside one transaction.
- `facture.id_commande → commande.id_cmd` (`ON DELETE CASCADE`, one per order).
- `avis.id_produit → produit.id_prod` (`ON DELETE CASCADE`).
- `CHECK` constraints guard prices, stock, quantities, ratings and promo
  percentages.

`db_projet.sql` never creates or writes a user table. The foreign keys to the
user module are added only at merge time; the exact `ALTER TABLE` statements are
kept as comments at the bottom of the script.

## Routes

All routes go through `index.php`. “Login” means the visitor is redirected to the
user module login page when `marketplace_current_user_id()` returns `null`.

### Front Office

| Route | Method | Controller (`Controllers/Front Office/`) | Action | Login |
|---|---|---|---|---|
| `?page=accueil` | GET | `ReadAccueil.php` | Storefront landing page (default route) | Yes (unless `MARKETPLACE_FRONT_REQUIRES_LOGIN=false`) |
| `?page=produit` | GET | `ReadProduit.php` | Catalogue with `q`, `categorie`, `prix_min`, `prix_max`, `dispo`, `tri`, `p` | Yes (unless `MARKETPLACE_FRONT_REQUIRES_LOGIN=false`) |
| `?page=produit&action=show&id=1` | GET | `DetailsProduit.php` | Product details + gallery + reviews | Yes (unless `MARKETPLACE_FRONT_REQUIRES_LOGIN=false`) |
| `?page=panier` | GET | `ReadPanier.php` | Cart and totals | **Yes** |
| `?page=panier&action=add` | POST | `AddPanier.php` | Add a product | **Yes** |
| `?page=panier&action=update` | POST | `UpdatePanier.php` | Update quantities (`qte[id]`) | **Yes** |
| `?page=panier&action=remove` | POST | `RemovePanier.php` | Remove one line | **Yes** |
| `?page=panier&action=clear` | POST | `ClearPanier.php` | Empty the cart | **Yes** |
| `?page=panier&action=promo` | POST | `PromoPanier.php` | Apply/remove a promo code | **Yes** |
| `?page=panier&action=checkout` | POST | `CheckoutPanier.php` | Create the order and invoice | **Yes** |
| `?page=commande` | GET | `ReadCommande.php` | Order history (`status`, `date_from`, `date_to`) | **Yes** |
| `?page=commande&action=show&id=1` | GET | `DetailsCommande.php` | Order detail | **Yes** |
| `?page=avis&action=create` | POST | `CreateAvis.php` | Publish a review | **Yes** |
| `?page=avis&action=update&id=1` | POST | `UpdateAvis.php` | Edit own review | **Yes** |
| `?page=avis&action=delete&id=1` | POST | `DeleteAvis.php` | Delete own review | **Yes** |
| `?page=facture` | GET | `ReadFacture.php` | Invoice list | **Yes** |
| `?page=facture&action=show&id=1` | GET | `DetailsFacture.php` | Download own invoice PDF | **Yes** |
| `?page=chatbot&action=message` | POST | `SendMessage.php` | Send chatbot message (JSON) | **Yes** (401 JSON) |
| `?page=chatbot&action=history` | GET | `HistoryMessage.php` | Load persisted chatbot history (JSON) | **Yes** (401 JSON) |
| `?page=update-message` | POST | `UpdateMessage.php` | Edit user chatbot message & regenerate reply (JSON) | **Yes** (401 JSON) |
| `?page=delete-message` | POST | `DeleteMessage.php` | Delete user chatbot message & paired reply (JSON) | **Yes** (401 JSON) |

### Back Office

Protected by role (`admin` only via `index.php`).

| Route | Method | Controller (`Controllers/Back Office/`) | Action |
|---|---|---|---|
| `?page=dashboard` | GET | `DashboardMarketplace.php` | Period-scoped KPIs (`periode`), Chart.js charts & tables |
| `?page=admin-produit` | GET | `ReadProduit.php` | Product table (`categorie` filter) |
| `?page=admin-produit&action=create` | GET/POST | `CreateProduit.php` | Create a product (with media) |
| `?page=admin-produit&action=update&id=1` | GET/POST | `UpdateProduit.php` | Edit a product (with media) |
| `?page=admin-produit&action=delete&id=1` | POST | `DeleteProduit.php` | Delete a product and its media |
| `?page=admin-commande` | GET | `ReadCommande.php` | All orders (`status` filter) |
| `?page=admin-commande&action=show&id=1` | GET | `DetailsCommande.php` | Order detail |
| `?page=admin-commande&action=update&id=1` | POST | `UpdateCommande.php` | Change order status |
| `?page=admin-commande&action=delete&id=1` | POST | `DeleteCommande.php` | Delete order, lines and invoice |
| `?page=admin-avis` | GET | `ReadAvis.php` | Review moderation table |
| `?page=admin-avis&action=delete&id=1` | POST | `DeleteAvis.php` | Delete any review |
| `?page=admin-facture` | GET | `ReadFacture.php` | Invoice table |
| `?page=admin-facture&action=show&id=1` | GET | `DetailsFacture.php` | Download any invoice PDF |
| `?page=admin-facture&action=regenerate&id=1` | POST | `RegenerateFacture.php` | Re-sync invoice totals from its order |

Any other `page` or `action` returns HTTP 404.

## Accès par rôle

- **Rôles** : `admin` (Back Office uniquement) et `client` (Front Office uniquement). Un utilisateur connecté sans valeur de rôle en session est traité comme `client`.
- **Clé de session** : `$_SESSION['user_role']` (`MARKETPLACE_SESSION_ROLE_KEY`).
- **Garde dans `index.php`** : chaque route déclare `'office' => 'front'|'back'` et définit `MARKETPLACE_OFFICE`. Sauf catalogue public si `MARKETPLACE_FRONT_REQUIRES_LOGIN` vaut `false`, tout visiteur non connecté est redirigé vers `MARKETPLACE_LOGIN_URL` (ou reçoit HTTP 401 JSON pour les endpoints chatbot). Un `client` accédant au Back Office reçoit HTTP 403 (`Accès refusé`), et un `admin` accédant au Front Office est redirigé vers `index.php?page=dashboard`.
- **Switch dev (`?dev_role=admin|client`)** : lorsque `MARKETPLACE_DEV_MODE` vaut `true`, `config.php` enregistre `?dev_role=admin|client` dans `$_SESSION['marketplace_dev_role']` pour basculer de rôle en développement autonome.
- **À remplacer lors de la fusion avec le module utilisateur** :
  - `marketplace_current_user_role()` (et les 4 autres fonctions d'intégration dans `Views/Shared/functions.php`)
  - `MARKETPLACE_LOGIN_URL`, `MARKETPLACE_LOGOUT_URL`, `MARKETPLACE_SESSION_ROLE_KEY` dans `config.php`
  - `MARKETPLACE_DEV_MODE`, `MARKETPLACE_DEV_ROLE` et le bloc `?dev_role` dans `config.php` (à supprimer ou désactiver).

## À remplacer au merge (module utilisateur)

Marketplace owns no user entity, user model or `users` table. Authentication and role separation rely on the shared `MEDLINKSESSID` session (cookie path `/`) and the integration guard in [index.php](index.php). See [Accès par rôle](#accès-par-rôle) for access rules.

**Files and symbols to replace or remove at merge:**

1. **[config.php](config.php)**:
   - `MARKETPLACE_LOGIN_URL` & `MARKETPLACE_LOGOUT_URL` (currently pointing to placeholder URLs under `/ESPRIT-PI-DEV-2A2-2627-MedLink/...`)
   - `MARKETPLACE_SESSION_USER_KEY` (`user_id`), `MARKETPLACE_SESSION_USER_NAME_KEY` (`user_name`), `MARKETPLACE_SESSION_USER_EMAIL_KEY` (`user_email`), `MARKETPLACE_SESSION_ROLE_KEY` (`user_role`), `MARKETPLACE_ROLE_ADMIN`, `MARKETPLACE_ROLE_CLIENT`, `MARKETPLACE_FRONT_REQUIRES_LOGIN`
   - Dev-only fallback & switch (**REMOVE AT MERGE**): `MARKETPLACE_DEV_MODE`, `MARKETPLACE_DEV_ROLE`, `MARKETPLACE_DEV_USER`, and the `$_GET['dev_role']` block (`$_SESSION['marketplace_dev_role']`).
2. **[Views/Shared/functions.php](Views/Shared/functions.php)**:
   - `marketplace_current_user_id()`, `marketplace_current_user_name()`, `marketplace_current_user_email()`, `marketplace_require_login()`, `marketplace_current_user_role()`, `marketplace_is_admin()`, `marketplace_is_client()`, `marketplace_home_url()`.
3. **[db_projet.sql](db_projet.sql)**:
   - Run the commented `ALTER TABLE` foreign-key statements at the bottom of `db_projet.sql` (`fk_commande_user`, `fk_avis_user`).
   - **Important**: development sample data uses `id_user = 1`. Before adding those foreign keys (or enabling real user accounts), purge or remap any rows with `id_user = 1` in `commande`, `avis`, and `chatbot_messages` so they match real user IDs in `users`.

Do **not** include the user module's `config.php` from Marketplace files (`class Config` collision). Both modules communicate strictly through the shared session.

## Getting Started

### Prerequisites

| Requirement | Version |
|---|---|
| PHP | 8.1 or newer, with `pdo_mysql`, `fileinfo` and `mbstring` |
| MySQL | 8.0 or newer (MariaDB 10.4+ also works) |
| Web server | Apache (WAMP/XAMPP) or the PHP built-in server |
| User module | Optional for standalone use; required after merge (`ESPRIT-PI-DEV-2A2-2627-MedLink`) |

No Composer, npm or build step is required. FPDF is already vendored.

### Installation

1. **Place both modules in the web root** (`www` for WAMP, `htdocs` for XAMPP):

   ```
   www/
   ├── Module-Marketplace/                  ← this repository
   └── ESPRIT-PI-DEV-2A2-2627-MedLink/      ← authentication module
   ```

   The user module is optional while the Marketplace runs standalone. Its folder
   name only matters for `MARKETPLACE_LOGIN_URL`; edit that constant in
   `config.php` if you rename the folder.

2. **Start Apache and MySQL.** Installing the user module is not required for
   the standalone Marketplace: the development fallback supplies a user id and
   display snapshots.

3. **Import the single Marketplace SQL file** (`db_projet.sql` is the only SQL file to import):

   ```bash
   mysql -u root -p < db_projet.sql
   ```

   Or import `db_projet.sql` through phpMyAdmin. The script creates `db_projet`
   and all its tables (including `produit_media` and `chatbot_messages`), and
   seeds sample data. It is safe to run again. It does not create or touch a user table.

4. **Check database, company & chatbot configuration in `config.php`**:
   Database credentials (`localhost`, `db_projet`, `root`, `''`) and optional company invoice constants (`MARKETPLACE_COMPANY_ADDRESS`, `MARKETPLACE_COMPANY_PHONE`, `MARKETPLACE_COMPANY_TAX_ID`) live in `config.php`.
   The chatbot LLM API key is **never** stored in `config.php`: set environment variable `MEDLINK_CHATBOT_API_KEY` or place the key on the first line of `../chatbot_api_key.txt` (outside the module folder, e.g., `C:\wamp64\www\chatbot_api_key.txt`).

5. **Open the module**:

   ```
   http://localhost/Module-Marketplace/index.php
   ```

   With the PHP built-in server, from the `www` directory:

   ```bash
   php -S localhost:8000
   ```

   then open <http://localhost:8000/Module-Marketplace/index.php>. With the user
   module installed on the same host, the shared `MEDLINKSESSID` cookie is used
   automatically.

### Demo Data

The seed script leaves the product catalogue empty (`0` products, `0` product media, `0` reviews) so products can be uploaded from scratch in the Back Office (`?page=admin-produit`). It seeds three promo codes and one standalone delivered sample order/invoice linked to `id_user = 1`.

**Development user** (`MARKETPLACE_DEV_USER`, active while
`MARKETPLACE_DEV_MODE` is `true`):

| Field | Value |
|---|---|
| Id | `1` |
| Name | `Client Démo` |
| E-mail | `demo@medlink.local` |

**Promo codes**

| Code | Discount | Active |
|---|---|---|
| `MEDLINK10` | 10 % | Yes |
| `BIENVENUE5` | 5 % | Yes |
| `MAINTENANCE20` | 20 % | No (tests the rejection path) |

The sample order `CMD-<year>-0001` (with `MEDLINK10`: `143,730 TND` HT, `27,310 TND` VAT, `7,000 TND` delivery, `178,040 TND` TTC) and its invoice `FAC-<year>-0001` use `id_user = 1`. Purge or remap these demo rows before adding user foreign keys at merge.

## Usage

**Customer walkthrough**

1. Open `?page=produit`, search for “fauteuil”, filter by category and price,
   then open a product.
2. Add a quantity to the cart; the header badge updates.
3. Open `?page=panier`, change quantities, apply `MEDLINK10`, and check the
   HT/TVA/delivery/TTC breakdown.
4. Click **Valider la commande**. Standalone, the development user is used
   automatically. After the merge, an anonymous visitor is sent to the user
   module login page and returns to the cart.
5. The order is created, stock is decremented, and you land on the order detail
   page. Download the invoice PDF from the order or from `?page=facture`.
6. Open the product again and publish a review. Edit or delete it from the same
   page; a second review for the same product is rejected.

**Manager walkthrough**

1. Open `?page=dashboard` for revenue, pending orders, low stock and latest
   activity.
2. Open `?page=admin-commande`, filter by status, open an order and move it from
   `En attente` to `Confirmée`, `Expédiée` or `Livrée`.
3. Open `?page=admin-facture` to download any invoice or re-sync its totals.
4. Open `?page=admin-avis` to moderate reviews, or `?page=admin-produit` to edit
   stock and prices and to see the stock value.

**Verifying a change**

```bash
php -l index.php          # repeat for every modified PHP file
```

Then walk the affected routes in the browser and check the Apache/PHP error log.

## Security Notes and Limitations

**Implemented**

- PDO prepared statements everywhere, including dynamic filters, with values
  bound and `ATTR_EMULATE_PREPARES` disabled.
- All dynamic HTML output escaped through `e()` / `htmlspecialchars()`.
- Ownership checks on orders and invoices, scoped by the integration user id in
  SQL.
- Checkout in a transaction with `SELECT … FOR UPDATE` and guarded stock
  updates.
- Upload validation by size, real MIME (`finfo`), `getimagesize()` (images), random `uniqid()` filenames, and disk cleanup on product delete/update.
- Session cookie with `HttpOnly`, `SameSite=Lax`, `Secure` under HTTPS, and `session.use_strict_mode`.
- Direct-access guard (`MARKETPLACE_ENTRY`) in `index.php`, `config.php`, and all `Controllers/`, `Models/`, and `Views/` PHP files (excluding `fpdf`).
- Whitelisted router (`index.php`) with role isolation (`admin` vs `client`) and HTTP 405 enforcement on write endpoints.

**Deliberate limitations**

- **No authentication pages or user table in this module.** User lifecycle belongs to `ESPRIT-PI-DEV-2A2-2627-MedLink`.
- **No CSRF tokens on HTML forms.** Chatbot JSON endpoints enforce session CSRF tokens; HTML forms rely on the host platform at merge.
- **`db_projet.sql` remains in the module root** (no `.htaccess` server rule in this standalone module).
- **Development fallback enabled by default.** `MARKETPLACE_DEV_MODE = true` acts as user `1` until removed or disabled at merge.
- **No user foreign keys yet.** `commande.id_user`, `avis.id_user`, and `chatbot_messages.id_user` remain plain indexed columns until merge.
- **Single currency (`TND`) and single VAT rate (`19 %`)** by design.

## Contributing

This is an academic project, but review notes and improvements are welcome.

1. **Fork** the repository and create a branch:

   ```bash
   git clone https://github.com/<your-account>/<repository>.git
   cd <repository>
   git checkout -b feature/<short-description>
   ```

2. **Keep the conventions**: SQL only in models, HTML only in views, prepared statements only, `e()`/`htmlspecialchars()` on every output, `require_once` with `__DIR__` paths, `MARKETPLACE_ENTRY` guard at the top of PHP files, one action controller class per file in `Controllers/Front Office/` or `Controllers/Back Office/`, and one model class per file in `Models/`.

3. **Verify** with `php -l` on every modified PHP file and by walking the
   affected routes.

4. **Commit and push**, then open a pull request describing what changed and
   which routes you tested.

## License

No open-source license has been chosen for this project yet, because it is
submitted as academic coursework. Until a `LICENSE` file is added, all rights are
reserved by the authors and the code may not be redistributed.

## Acknowledgments

- **Esprit School of Engineering – Tunisia**, for the academic framework and the
  PIDEV module that shaped this project.
- The **PHP**, **MySQL** and **PDO** maintainers, whose documentation underpins
  every layer of this module.
- **Olivier Plathey** and the FPDF contributors, for the PDF library vendored in
  `Views/assets/lib/fpdf/`.
>>>>>>> f4ee99b (module market place avec métiers avancée)
