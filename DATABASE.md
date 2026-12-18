# Database — Nexora

Production: **MySQL 8 / MariaDB 10.6+** with `utf8mb4` / `utf8mb4_unicode_ci`. Local development and tests use **SQLite**. Migrations use Laravel's schema builder and avoid SQLite-only SQL.

## Conventions

- Table names are plural snake_case: `products`, `product_plans`, `order_items`, `license_activations`, `service_request_events`.
- Primary keys: auto-increment `bigint unsigned` `id`.
- Money is stored as **integer Toman** (`price`, `total`, `unit_price`, `amount`, `quoted_amount`, ...). Never floats. Currency conversion to Rial (×10) happens only in the Zarinpal gateway.
- Dates/times are stored in UTC (`created_at`, `updated_at`, `paid_at`, `expires_at`, ...) and displayed in Tehran time via `jalali()` / `jalali_datetime()` helpers.
- Foreign keys are constrained where safe; frequently filtered columns (`status`, `slug`, `email`, `license_key`, `order_id`, `user_id`, `product_id`) are indexed.
- JSON columns (`content`, `settings`, `snapshot`, `features`, `specs`, `payload`, `abilities`, `attachments`) are cast to arrays on the models.
- Timestamps: `created_at`, `updated_at` on all domain tables unless noted.

## Migration files

| File | Domain |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | Laravel default `users` base table |
| `0001_01_01_000001_create_cache_table.php` | Cache + cache_locks (database cache store) |
| `0001_01_01_000002_create_jobs_table.php` | Jobs + failed_jobs (optional queue) |
| `2026_01_01_000001_add_profile_fields_to_users_table.php` | `phone`, `city`, `province`, `postal_code`, `address`, `avatar`, `status`, `last_login_at`, 2FA columns |
| `2026_01_01_000002_create_rbac_and_system_tables.php` | `roles`, `permissions`, `permission_role`, `role_user`, `settings`, `media`, `audit_logs`, `api_tokens`, `user_notifications`, `addresses` |
| `2026_01_01_000003_create_cms_tables.php` | `pages`, `page_sections`, `page_revisions`, `menus`, `menu_items`, `faq_categories`, `faqs`, `banners`, `testimonials`, `blog_categories`, `blog_posts`, `tags`, `blog_post_tag`, `kb_categories`, `kb_articles` |
| `2026_01_01_000004_create_catalog_tables.php` | `product_categories`, `products`, `product_images`, `product_plans`, `product_variants`, `product_versions`, `product_related`, `wishlists` |
| `2026_01_01_000005_create_commerce_tables.php` | `carts`, `cart_items`, `discounts`, `orders`, `order_items`, `payments`, `invoices`, `inventory_movements`, `shipments`, `return_requests` |
| `2026_01_01_000006_create_licensing_tables.php` | `licenses`, `license_activations`, `subscriptions` |
| `2026_01_01_000007_create_support_tables.php` | `ticket_categories`, `tickets`, `ticket_messages`, `feedbacks`, `contact_messages`, `service_requests`, `service_request_events` |
| `2026_12_18_000001_add_hardening_columns_and_tables.php` | Soft deletes for products/users, `fulfillment_requires_shipping`, `is_returnable`, encrypted license key column + `license_key_hash` backfill, cart unique indexes, order shipping method/idempotency, inventory movement before/after, release checksum, API token revocation, new `inventory_reservations`, `discount_reservations`, `refunds` tables. Rollback verified on SQLite, MariaDB 10.11.11 and MySQL 8 CI: restores a dedicated `user_id` index before dropping unique constraints, and removes `users.anonymized_at`. |

Laravel's default `password_reset_tokens` and `sessions` tables are also migrated (session driver = database).

## Database verification

- SQLite: `migrate:fresh --seed`, rollback of the hardening migration, re-migrate, and the full test suite pass.
- MariaDB 10.11.11 (local Linux binary, port 3307): the same migration cycle and 69 tests (388 assertions) pass.
- MySQL 8.0: GitHub Actions CI service runs the same migration/rollback/test cycle and passes on commit `8a1bb50`.
- `composer.json` pins the Composer platform PHP to 8.2.37 so the lock file stays installable on shared hosts running PHP 8.2 (no Symfony 8 / PHP 8.4-only packages).

## Table reference (key columns)

### Users, RBAC, system
- **users** — name, email (unique), password, status (`active|suspended`), phone, city, province, postal_code, address, avatar, last_login_at.
- **roles** — name (unique, e.g. `super_admin`), title, description, is_system.
- **permissions** — name (unique, e.g. `products.manage`), title, group.
- **role_user** — role_id, user_id. **permission_role** — permission_id, role_id.
- **settings** — key (unique), value (text), group (`general`, `contact`, `seo`, `payment`, `theme`), type.
- **media** — user_id, disk, path, filename, original_name, mime, size, alt, title.
- **audit_logs** — user_id, action, description, auditable_type, auditable_id, ip_address, user_agent.
- **api_tokens** — user_id, name, token_hash (sha256, unique), abilities (json), last_used_at, expires_at. Plain tokens are never stored.
- **user_notifications** — user_id, title, body, url, type, is_read, read_at.
- **addresses** — user_id, title, recipient_name, phone, province, city, address, postal_code, is_default.

### CMS
- **pages** — title, slug (unique), excerpt, content (HTML), template (`default|landing|legal`), status (`draft|published|scheduled`), published_at, meta_title, meta_description, og_image, show_in_sitemap, is_system, author_id. The homepage is the page with `slug = home`.
- **page_sections** — page_id, type (key in `config/nexora.php::section_types` / `SectionSchema`), name, content (json per type), settings (json: anchor, spacing, surface), sort_order, is_visible.
- **page_revisions** — page_id, user_id, snapshot (json: page fields + sections array), note, created_at. Created on page creation, on save with "ثبت نسخه", manually, and automatically before a restore.
- **menus** — name, slug (unique), location (`header|footer_1|footer_2|...`). **menu_items** — menu_id, parent_id (self, one level of children), title, url, route_name, target, icon, is_visible, sort_order.
- **faq_categories** / **faqs** — question, answer (sanitised HTML), category_id, product_id (optional), is_published, sort_order.
- **banners** — title, subtitle, image, link, position (`announcement`, `home_*`), is_active, starts_at, ends_at, sort_order.
- **testimonials** — name, role, quote/body, avatar, rating, is_published, sort_order (not seeded; homepage section hides itself when empty).
- **blog_categories**, **blog_posts** (title, slug, excerpt, body, cover_image, category_id, author_id, status, published_at, view_count, meta_*), **tags**, **blog_post_tag**.
- **kb_categories**, **kb_articles** (title, slug, excerpt, body, category_id, product_id, is_published, helpful_yes/helpful_no).

### Catalog
- **product_categories** — name, slug, description, icon, image, sort_order, is_active.
- **products** — category_id, name, slug (unique; route key), sku, type (`software|hardware|hybrid|digital|service|custom|bundle`), tagline, short_description, description, features/specs/compatibility (json), requirements, docs, price_type (`one_time|lifetime|subscription|custom|contact|free`), price, compare_at_price, billing_interval, is_featured, is_active, status (`draft|published|archived`), track_stock, stock_quantity, low_stock_threshold, weight, barcode, warranty_months, video_url, meta_*, og_image, sort_order, published_at.
- **product_images** — product_id, path, alt, sort_order.
- **product_plans** — product_id, name, price_type, price, billing_interval, duration_days, features (json), is_popular, is_active, sort_order.
- **product_variants** — product_id, name, sku, price, stock_quantity, attributes (json), is_active.
- **product_versions** — product_id, version, channel (`stable|beta`), file_path (private disk), file_name, file_size, release_notes, system_requirements, is_latest, is_deprecated, downloads_count, released_at.
- **product_related** — product_id, related_product_id (pivot). **wishlists** — user_id, product_id.

### Commerce
- **carts** — user_id (nullable) or session_id. **cart_items** — cart_id, product_id, plan_id, variant_id, quantity, unit_price (informational; price is recalculated at checkout).
- **discounts** — code (unique), type (`percent|fixed`), value, min_order_total, max_uses, used_count, starts_at, expires_at, is_active.
- **orders** — order_number (unique), user_id, status, payment_status (`unpaid|pending|paid|refunded`), subtotal, discount_total, shipping_total, total, discount_code, customer_note, admin_note, billing_*, shipping_address (json), requires_shipping, placed_at, paid_at, completed_at.
- **order_items** — order_id, product_id, plan_id, variant_id, license_id, name, sku, type, unit_price, quantity, total, snapshot (json), download_access.
- **payments** — order_id, provider (`manual|bank_transfer|zarinpal|other`), provider_ref, amount, status (`pending|verified|failed|cancelled|refunded`), payload (json), verified_at.
- **invoices** — order_id, user_id, invoice_number (unique), amount, status (`issued|paid|cancelled`), issued_at.
- **inventory_movements** — product_id, variant_id, type (`in|out|adjustment`), quantity, reason, reference, user_id.
- **shipments** — order_id, carrier, tracking_code, status (`pending|preparing|shipped|delivered|returned`), notes, shipped_at, delivered_at.
- **return_requests** — order_id, user_id, reason, status (`requested|approved|rejected|received|refunded`), refund_amount, admin_note, resolved_at.

### Licensing
- **licenses** — product_id, user_id, order_item_id, plan_id, license_key (unique, format `NXR-XXXX-XXXX-XXXX-XXXX`), status (`active|revoked|suspended|expired`), type (`lifetime|subscription`), expires_at, max_activations, notes.
- **license_activations** — license_id, device_id, device_name, os, ip, activated_at, last_seen_at, deactivated_at. A device is active while `deactivated_at IS NULL`; the active count must stay below `max_activations`.
- **subscriptions** — user_id, product_id, plan_id, license_id, order_id, status (`active|pending|expired|cancelled`), starts_at, ends_at, price, billing_interval, auto_renew.

### Support
- **ticket_categories** — name, sort_order, is_active. **tickets** — ticket_number (unique), user_id, product_id, category_id, subject, priority (`low|normal|high|urgent`), status (`open|pending|answered|resolved|closed`), assigned_to, last_reply_at. **ticket_messages** — ticket_id, user_id, body, is_internal_note, attachments (json).
- **feedbacks** (note the plural table name) — tracking_code (unique), user_id, product_id, type, subject, body, attachments (json), status, admin_note, reply, is_useful, name, email, ip.
- **contact_messages** — name, email, phone, subject, message, status (`new|read|replied|archived`), admin_note, ip, user_id.
- **service_requests** — tracking_code (unique), user_id, product_id, name, phone, email, organization_name, organization_type, city, user_count, services (json), current_setup, preferred_contact, description, status, quoted_amount, admin_note, scheduled_at. **service_request_events** — service_request_id, user_id, status, note, created_at.

## Key invariants

- An order is `paid` only with a `payments` row `status=verified` and a non-empty `provider_ref` (`OrderService::markPaid`).
- Fulfilment (`OrderService::fulfill`) issues licenses for `software`, `digital`, `hybrid` and `bundle` order items, creates subscriptions for subscription price types, and sets `order_items.download_access`.
- `licenses.license_key` is generated randomly (CSPRNG) and unique; API validation checks status, expiry, optional product and activation count.
- Prices/totals are recalculated from DB values in `CartService::resolvePrice` and `OrderService::createFromCart`.
- Products and users are soft-deleted. Product deletion archives/unpublishes the product; licenses, subscriptions, payments and order items are never cascade-deleted.
- User deletion anonymizes personal fields (`anonymized_at`) and soft-deletes the account; financial, license and support history stays linked to the original user id.
- On-hand stock belongs to the variant when a variant is selected, otherwise to the product. Available stock = on-hand minus active `inventory_reservations`. Payment commits reservations and consumes stock; cancellation/expiry releases them.
- Discounts use `discount_reservations`: max uses are checked under a lock on order creation, incremented in `used_count` only when the order is paid, and released when unpaid orders are cancelled.
- `licenses.license_key` stores an encrypted value (`enc:` prefix) and `license_key_hash` stores the SHA-256 lookup hash. Legacy plaintext values remain readable and are encrypted on next save.
- `refunds` stores confirmed refund records (amount, reference, confirmer, timestamp). Orders only become `refunded`/`partially_refunded` through `RefundService`.
- Orders carry an optional `idempotency_key` unique per user to prevent duplicate checkout submissions.
