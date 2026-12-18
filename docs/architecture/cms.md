# CMS

## Pages and sections

- A page is a `pages` row (`title`, `slug`, `template`, `status`, optional `content` HTML for legal/text pages, SEO fields, `show_in_sitemap`).
- The homepage is the page with `slug = home`. `HomeController` loads it with visible sections (cached under `cms.page.home`; the cache key is cleared on any page/section change).
- `GET /p/{slug}` renders any published page (`Public\PageController@show`). `about` and `services` routes fall back to their CMS pages or seeded defaults.
- A page's body is an ordered list of `page_sections`. Each section has:
  - `type` — key in `SectionSchema::all()` / `config('nexora.section_types')`
  - `name` — internal label
  - `content` — JSON keyed by the type's fields
  - `settings` — `anchor`, `spacing` (`normal|compact|spacious`), `surface` (`default|alt`)
  - `sort_order`, `is_visible`
- Section types and fields are declared once in `App\Support\SectionSchema` (field types: `text`, `textarea`, `richtext`, `image`, `select`, `number`, `checkbox`, `lines`, `lines_pair`). `SectionSchema::parse()` reads the admin form, sanitises rich text (`HtmlSanitizer`), keeps existing images when no new file is uploaded, and validates required fields.
- Rendering: `resources/views/partials/render-sections.blade.php` loops over visible sections and includes `resources/views/sections/{type}.blade.php` with `$section` and `$content`. Unknown types are skipped safely.
- Admin editor (`Admin\PageController`, views `admin/pages/edit.blade.php`) supports: add section, edit fields per schema (generated form), reorder up/down, toggle visibility, delete, page settings, preview (`/admin/pages/{page}/preview`, works for drafts) and revision history.
- Testimonials and stats sections contain no fabricated data: the testimonials section is omitted when no published testimonials exist; stats are only rendered from values an editor enters.
- Image fields in sections upload to `storage/app/public/sections/YYYY/MM/` (validated image, max 4 MB) and store the relative path.

## Revisions

- `page_revisions` stores a JSON snapshot of page fields plus all sections (`type`, `name`, `content`, `settings`, `sort_order`, `is_visible`), the author and a note.
- Snapshots are created: on page creation, when "ثبت نسخه" is checked in the page form, via the manual "ثبت نسخه" form, and automatically before restoring a revision (so a restore is itself reversible).
- Restoring replaces page fields and all sections inside a transaction.

## Menus

- `menus` are identified by `slug` and bound to a `location` (`header`, `footer_1`, `footer_2`, ...). The layout composer loads menus for header/footer locations with visible items and their visible children (one level of nesting).
- Each `menu_item` targets either a named route (`route_name`, validated with `Route::has`) or a URL (`url`), with `target` `_self|_blank`, optional `icon` name (from the icon component), `sort_order` and `is_visible`. A blank route name falls back to URL and vice-versa; `href` is computed by `MenuItem::getHrefAttribute()`.

## Settings

- `settings` is a key/value table read through `SettingsRepository` (cached forever until a write flushes `settings.all`), exposed in Blade as `setting($key, $default)`.
- Admin → Settings tabs: **General** (`site_name`, `site_tagline`, `site_description`, `footer_about`, `copyright_text`, `default_theme`), **Contact** (phone(s), email, address, city, hours, map URL, social links, intro), **SEO** (`seo_meta_title`, `seo_meta_description`, `seo_keywords`, `seo_og_image` upload), **Payment** (`payment_instructions` plus read-only integration status), **Theme** (`theme.default`).
- Contact/social fields are empty by default. Templates hide empty values rather than showing placeholders or invented details.
- Integration status (payments, SMS, mail) is derived from environment/config, not stored in the database.

## Other content models

- **FAQ:** `faq_categories` and `faqs` (category, optional product, published flag, order). Public `/faq` groups by category; product pages show FAQs linked to that product.
- **Blog:** `blog_categories`, `blog_posts`, `tags`, `blog_post_tag`. Index supports category/tag filters; posts have cover image, status, publish date, view counter and SEO fields.
- **Knowledge base:** `kb_categories`, `kb_articles` (published flag, optional product link) shown under `/support` and `/support/kb/{slug}`.
- **Banners:** position `announcement` renders a dismissible bar above the header when active and within its date window.
- **Media library:** `media` rows reference files on the `public` disk with alt/title; admin can upload up to 10 files at once (images ≤ 4 MB, documents ≤ 10 MB), edit metadata, copy URL, open and delete (deletes the file).
- **Rich text sanitisation:** `HtmlSanitizer` allowlists safe tags/attributes, strips scripts, event handlers and dangerous URLs; applied to page content, section richtext fields, product description/docs, blog and KB bodies, FAQ answers, and simple-CRUD richtext fields.
