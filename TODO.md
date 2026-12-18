# Nexora — TODO

Status legend: `[x]` verified, `[ ]` not done yet.

## Phase 1 — Research and Architecture
- [x] Inspect workspace (empty Laravel-ready workspace, no uploaded assets on disk)
- [x] Review design reference (Scalable template: dark glass panels, violet glow, large type)
- [x] Recreate Nexora logo as SVG from the supplied reference images
- [x] Select stack: Laravel 12 (PHP 8.2+), MySQL (SQLite for local/tests), Blade + Alpine.js + Tailwind CSS 4 + Vite
- [x] Define database schema (see DATABASE.md)
- [x] Create TODO.md and AGENTS.md

## Phase 2 — Foundation
- [x] Install Laravel 12, npm dependencies, Vazirmatn font
- [x] Configure .env.example, config/nexora.php, Persian locale
- [x] Migrations for all domains
- [x] Models with relationships
- [x] Auth (register/login/logout/password reset) + rate limiting
- [x] RBAC (roles, permissions, policies, middleware)
- [x] Base layouts (public, customer, admin)

## Phase 3 — Design System
- [x] Three themes (dark, light, nexora) with CSS variables and persistence
- [x] RTL foundation, Persian typography, logical properties
- [x] UI components: buttons, cards, forms, modals, badges, alerts, tables
- [x] Navbar (CMS menu, mobile menu, theme switcher) and footer (CMS)
- [x] Animation utilities with prefers-reduced-motion support

## Phase 4 — Public Website
- [x] Homepage (CMS sections)
- [x] Product listing with search, filters, sorting
- [x] Product detail (plans, gallery, specs, FAQ, related)
- [x] About, Services, Contact, FAQ, Blog, Blog article, custom pages
- [x] Support Center, Feedback, Service request, Track request
- [x] Cart, Checkout, Order confirmation
- [x] 404 and maintenance pages

## Phase 5 — CMS
- [x] Block-based page builder (sections, reorder, visibility, drafts, publish, preview)
- [x] Revision history and restore
- [x] FAQ + categories management
- [x] Menus management
- [x] Banners, testimonials, blog, KB
- [x] Media library
- [x] Settings (general, contact, SEO, theme, integrations)
- [x] HTML sanitizer for rich text

## Phase 6 — Product and Commerce
- [x] Product catalog (software, hardware, hybrid, digital, service, custom, bundle)
- [x] Pricing models (one-time, lifetime, subscription, custom, contact, free)
- [x] Product images, plans, variants, versions, features, specs, FAQs
- [x] Cart persistence (session + user)
- [x] Orders, order items, discounts, invoices, addresses
- [x] Inventory movements, shipments, returns
- [x] Payment provider abstraction (disabled by default, no fake payments)
- [x] License generation, activation, validation API
- [x] Download center with private file storage and authorization

## Phase 7 — Customer Portal
- [x] Dashboard overview
- [x] Profile and password
- [x] Orders and invoices
- [x] Licenses and devices
- [x] Downloads
- [x] Subscriptions
- [x] Support tickets
- [x] Service requests
- [x] Notifications
- [x] Wishlist

## Phase 8 — Admin Panel
- [x] Dashboard with real data and date filters
- [x] Products, categories, plans, variants, versions, licenses, subscriptions
- [x] Orders, discounts, inventory, shipments, returns, invoices
- [x] Users, roles and permissions
- [x] Tickets, feedback, contact messages, service requests
- [x] Blog, FAQ, pages, menus, banners, testimonials, media, KB
- [x] Settings, integrations status, audit logs
- [x] Audit logging of admin actions

## Phase 9 — Support and Services
- [x] Support Center ticketing with attachments and internal notes
- [x] Knowledge base
- [x] Feedback system with tracking code
- [x] Contact form
- [x] On-site service request workflow (Yazd)

## Phase 10 — Security and Optimization
- [x] Security headers, CSRF, rate limits, validation, escaping
- [x] Secure uploads (MIME + size), private storage for releases
- [x] Authorization tests, customer data isolation
- [x] Sitemap, robots.txt, meta tags, JSON-LD
- [x] Eager loading, indexes, pagination

## Phase 11 — QA
- [x] Backend feature tests — 46 tests, 229 assertions passing on SQLite in-memory (see TESTING.md)
- [x] Production asset build (`npm run build`)
- [x] HTTP smoke test of public pages, login, customer portal pages and all main admin pages (local `php artisan serve`)
- [x] Homepage visual check in the browser (desktop width, RTL, Vazirmatn, dark theme, no horizontal overflow)
- [x] Bug fixes from QA: Blade `@context` JSON-LD compile error, missing `AuthorizesRequests` trait, `feedbacks` table name, dashboard route name, admin user status field
- [ ] Full visual review of every page across mobile/desktop and all three themes (only homepage desktop was viewed in the browser; other pages verified by automated HTTP/HTML tests)
- [ ] MySQL runtime test (no MySQL server in this build VM; SQLite only)
- [ ] Live/sandbox payment test with a real Zarinpal merchant account (not available; gateway disabled by default)

## Phase 12 — Documentation and Delivery
- [x] README.md, DEPLOYMENT.md, SECURITY.md, DATABASE.md, TESTING.md, BACKUP-RESTORE.md, CHANGELOG.md
- [x] docs/architecture/ (overview, cms, commerce, licensing, payments, api, themes)
- [x] Final review and delivery report

## Known limits / not verified (see TESTING.md)
- [ ] MySQL migrations not executed against a real MySQL/MariaDB server
- [ ] Real payment gateway flow (Zarinpal REST v4 implemented, credentials unavailable, disabled by default)
- [ ] Real SMS/SMTP delivery (SMS driver is `log` only; mail defaults to `log`)
- [ ] `mysqldump` path of `nexora:backup` not executed (no `mysqldump` in VM)
- [ ] Two-factor authentication flow (schema fields exist only)
- [ ] Browser file uploads (media library, product images, release files) only covered by code paths/tests, not manually uploaded in a browser
