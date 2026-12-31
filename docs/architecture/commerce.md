# Commerce

## Product model

- `products.type` drives fulfilment: `software`, `hardware`, `hybrid`, `digital`, `service`, `custom`, `bundle`.
  - Licenses are issued for `software`, `digital`, `hybrid`, `bundle` items (see `LicenseService::createForOrderItem`).
  - Physical handling (`requires_shipping`) applies to `hardware`, `hybrid`, `bundle`.
- `products.price_type`: `one_time`, `lifetime`, `subscription`, `custom`, `contact`, `free`.
  - Purchasable types are `one_time`, `lifetime`, `subscription`, `free` (and not `service`/`custom`). `custom`/`contact` products show an inquiry CTA instead of add-to-cart.
- Plans (`product_plans`) allow alternative pricing (e.g. monthly vs lifetime) with their own `price_type`, `billing_interval`, `duration_days`, features and popularity flag. Variants (`product_variants`) can override price, carry stock and attributes. Stock is tracked only when `track_stock` is true.
- Versions (`product_versions`) store release metadata and a private `file_path`; `is_latest`, `is_deprecated`, `channel`, `file_size`, `downloads_count`.

## Cart

- `CartService::current()` returns the authenticated user's cart or a session-bound guest cart (`session('cart_session')`).
- `add()` rejects unpublished/inactive/unpurchasable products and resolves the price server-side via `resolvePrice()` (product price → active plan price → active variant price override; stock checks for tracked products/variants). Client-supplied prices are ignored.
- Guest cart is merged into the user's cart on login (`mergeOnLogin`).
- Discounts: `Discount::isValidFor($subtotal)` checks active flag, date window, minimum total, max uses; `calculate()` returns percent or fixed amount capped at subtotal. The applied code is kept in session; invalid codes are dropped.
- Cart totals displayed anywhere come from `CartService::summary()`.

## Checkout and orders

- `CheckoutController@store` validates billing fields, requires a shipping address (saved address or inline fields) when any item requires shipping, then calls `OrderService::createFromCart`.
- `OrderService::createFromCart` re-resolves every price, recomputes subtotal/discount/total inside a transaction, creates:
  - `orders` (status `pending_confirmation`, `payment_status=unpaid`, or `processing/paid` when total is 0),
  - `order_items` with product/plan/variant snapshot, `download_access` flag,
  - `inventory_movements` + stock decrement for tracked products,
  - `invoices` (`issued`, or `paid` for free orders),
  - a `pending` `payments` row for manual/offline follow-up when total > 0,
  - increments discount `used_count`, clears the cart.
- Free orders (`total = 0`) are fulfilled immediately.
- Order numbers: `NX-YYMMDD-XXXXX`; invoice numbers: `INV-...`; both generated with collision checks.

## Payment integrity

- `OrderService::markPaid($order, $provider, $reference, $payload)` is the only path to `payment_status=paid`:
  - rejects empty references and already-paid orders,
  - locks the order row, writes a `verified` payment row with the reference/payload, cancels pending payments, sets `paid_at`, marks the invoice `paid`,
  - calls `fulfill()` and only then completes.
- Admin "ثبت پرداخت تأییدشده" requires a provider and reference and logs the action; it is meant for bank transfers/manual confirmation. Staff are instructed never to use it without real payment evidence.
- Fulfilment (`fulfill`) issues licenses for eligible items, creates subscriptions for subscription pricing, sets `item.license_id` and `download_access`, moves status to `processing` (shipping) or `completed` (digital), and sends a customer notification.

## Post-purchase

- **Invoices:** created per order, listed in customer portal and admin.
- **Shipments:** admin adds carrier, tracking code, status (`pending|preparing|shipped|delivered|returned`) and notes per order; customers see them on the order page.
- **Returns:** customers can request a return on a paid order (`requested`); staff update status (`approved|rejected|received|refunded`), refund amount and note from the order page or `/admin/returns`. One open request per order.
- **Inventory:** adjustments (`in`, `out`, `adjustment`) record `inventory_movements` with reason, reference and user; low-stock items appear on the admin dashboard.
- **Order status values:** `pending_confirmation`, `pending_payment`, `paid`, `processing`, `completed`, `cancelled`, `refunded`. `paid` is only selectable manually once payment is paid.

## Known boundaries

- Shipping is a single manual flat rate (`SHIPPING_FLAT_RATE`) or explicitly free (`SHIPPING_FREE_ENABLED`) or a manual quote; no carrier-rate engine or per-city table. `shipping_total` is persisted on the order.
- Refunds are recorded internally in `refunds`/`refund_items` with item-level entitlement revocation; no automatic gateway refund API call is implemented (staff refund through the gateway/panel and record the reference).
- Tax/VAT is not modelled.
- Order status transitions go through `OrderService::transition()`; shipments require a paid/processing-compatible order and cannot be added to unpaid orders. Inventory reservation commit/release and checkout idempotency fingerprints are enforced transactionally.


## v0.2.2 return lifecycle and restocking

- Return status graph: `requested → approved|rejected`, `approved → received|rejected`, `received → refund_awaiting|refunded`, `refund_awaiting → refunded`. `rejected` and `refunded` are terminal; repeated refund completion is rejected with a row lock on the return request.
- Direct `requested → refunded` (or skipping `received`) is refused; staff must process review states first. A refund requires a positive amount and a provider-unique reference.
- Restocking happens only on transition to `received` when the admin explicitly confirms `restock` (checkbox in order/return views). Only shipped physical/hybrid/bundle items are restocked. The inventory movement reference is `RETURN-{returnId}-ITEM-{itemId}`, so retries cannot duplicate stock; `return_requests.restocked_at` records successful restocking.
- Partial returns accept item quantities; omitted items are not restocked when an item list is given.
- Download/download-center entitlement is digital-type-first (`software`, `digital`, `hybrid`, `bundle`): free physical products do not gain software download access. Paid item download access still requires a valid non-revoked, non-expired license where applicable, and release files must be present, non-future, non-deprecated and on the private disk.
