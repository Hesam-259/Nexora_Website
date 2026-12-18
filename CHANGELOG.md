# Changelog

All notable changes to Nexora are documented here. Format follows [Keep a Changelog](https://keepachangelog.com/); versions use [Semantic Versioning](https://semver.org/).

## [1.0.0] — 2026-12-18

First complete release of the Nexora website and commerce platform.

### Added — Foundation
- Laravel 12 application with Persian-first RTL configuration (`fa`, `Asia/Tehran`), Vazirmatn self-hosted font, logo SVG assets (mark, full, favicon).
- Three themes (dark, light, Nexora brand) driven by CSS variables/tokens, persisted in `localStorage` with a default from settings, plus a system/manual theme switcher.
- Design system in `resources/css/app.css` (buttons, cards, inputs, tables, badges, alerts, prose, responsive helpers, reduced-motion support) and Alpine.js stores for theme, toasts, mobile menu, reveal animations, rich-text toolbar and scroll progress.

### Added — Database and domain
- 7 domain migration files (users profile, RBAC/system, CMS, catalog, commerce, licensing, support) and Eloquent models for all entities.
- RBAC: roles, permissions, middleware (`permission`, `active`), policies for orders, tickets, licenses and service requests, audit logging of admin actions.
- Settings repository with cached key/value settings (general, contact, SEO, payment instructions, theme).

### Added — Public website
- CMS-driven homepage and block sections: hero, text+image, product grid, feature grid, feature highlight, CTA, FAQ, testimonials (hidden until real entries exist), stats, video, gallery, contact info, rich text.
- Product catalog with search, category/type filtering and sorting; product detail with plans, variants, gallery, specs, compatibility, FAQ, related products, versions and documentation.
- Static/CMS pages (about, services), contact page with form, FAQ, blog index/post/category/tag, support center with knowledge base, feedback form with tracking code, on-site service request form (Yazd) with tracking, request tracking, sitemap.xml, robots.txt, JSON-LD, error pages (403/404/429/500/503).

### Added — Commerce
- Guest and customer carts with server-side price resolution, discount codes, checkout with shipping address for physical/hybrid/bundle products.
- Orders, order items with snapshots, invoices, pending payments, inventory movements, shipments, return requests.
- `OrderService` with verified-payment-only `markPaid`, automatic fulfilment (licenses, subscriptions, download access) and free-order auto-fulfilment.
- Payment abstraction: `manual` gateway always available and no online charge; `ZarinpalGateway` (REST v4 request/verify) disabled unless `PAYMENT_ONLINE_ENABLED=true` and a merchant ID are set.

### Added — Licensing and downloads
- License generation (`NXR-XXXX-...` keys), activation limits per license, device deactivation, renewal, subscription records.
- Machine API `/api/v1` (health, license validate/activate/deactivate, latest version) with SHA-256 hashed bearer tokens.
- Customer download center serving private release files only after authorization (free product, active license, or paid order with download access).

### Added — Customer portal
- Dashboard with real counts and recent activity; orders and order detail with return requests; invoices; licenses with device management; subscriptions; downloads; support tickets with attachments; service requests; notifications; wishlist; profile, password and saved addresses.

### Added — Admin panel
- Dashboard with date-range filter, real revenue/orders/users/support stats, six-month revenue chart (hidden when there is no verified revenue), low-stock warnings, recent orders and audit activity.
- Product management (pricing, features/specs, images, plans, variants, versions with private files, related products, FAQs), categories, inventory adjustments with history.
- Orders (status, verified payment recording, shipments, returns), invoices, discounts, returns, licenses (manual issue, edit, device deactivation), subscriptions.
- Users and roles/permissions management; tickets (public replies and internal notes), feedback, contact messages, on-site service requests with status history.
- CMS: pages with section editor, reorder/hide, preview, revisions and restore; menus; blog, FAQ, knowledge base, banners, testimonials, media library; settings tabs (general, contact/social, SEO, payment, theme) with integration status (payments/SMS/mail) read from environment; audit log viewer.
- Generic CRUD engine (`SimpleCrudController`) powering straightforward content models with sanitised rich text and validated image/file uploads.

### Added — Operations and documentation
- `nexora:admin` command to securely create/promote administrators and `nexora:backup` command plus daily scheduler entry.
- Feature test suite (46 tests, 229 assertions) covering public pages, auth, RBAC, CMS, commerce, licensing API, downloads and support flows.
- Documentation: README, DEPLOYMENT, SECURITY, DATABASE, TESTING, BACKUP-RESTORE, CHANGELOG, AGENTS, TODO and `docs/architecture/*`.

### Known limitations in 1.0.0
- MySQL was not available in the build environment; automated tests and local runs used SQLite. Run a MySQL staging migration before production launch.
- Zarinpal integration follows the documented REST v4 flow but has not completed a live/sandbox payment (no credentials available). SMS has only a `log` driver and is disabled.
- Two-factor authentication columns exist but the 2FA flow is not implemented.
- Browser visual review in the final pass covered the homepage at desktop width; other pages were verified by automated HTTP/HTML tests, not by visual inspection across all themes and sizes.
