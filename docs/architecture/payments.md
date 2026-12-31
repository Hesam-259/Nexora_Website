# Payments, SMS and mail

## Defaults

- `PAYMENT_ONLINE_ENABLED=false`, `PAYMENT_DEFAULT_GATEWAY=manual`.
- `payment.gateways.manual` is always available; it never charges anything and simply leaves the order awaiting staff coordination. The checkout confirmation page and order page tell the customer that online payment is not active and that staff will contact them.
- `payment.zarinpal.enabled` is true only when `PAYMENT_ONLINE_ENABLED=true` **and** `ZARINPAL_MERCHANT_ID` is set.
- `SMS_ENABLED=false`; only `LogSmsDriver` exists (writes messages to the Laravel log). `SmsManager::status()` reports enabled/provider for the settings status card.
- Mail defaults to `MAIL_MAILER=log`.

## Gateway abstraction

`App\Services\PaymentManager` resolves gateways registered in `config/nexora.php` (`manual`, `zarinpal`). Each gateway implements `App\Services\Payments\PaymentGateway`:

```php
key(): string
title(): string
isEnabled(): bool
initiate(Order $order): array   // ['ok' => bool, 'redirect' => url?, 'message' => string?]
verify(Request $request, Order $order): array // ['verified' => bool, 'reference' => string?, 'payload' => array?, 'message' => string?]
```

## Flow with an online gateway enabled

1. Customer opens checkout and submits the order (`POST /checkout`). Order is created with `payment_status=unpaid` plus a pending `manual` payment placeholder.
2. On the thank-you page the customer may press "پرداخت آنلاین" (`POST /checkout/pay/{order}` with `gateway`). `CheckoutController@pay` checks ownership and gateway availability; disabled gateways return to the order page with a message.
3. `gateway->initiate($order)` calls the provider and returns a redirect URL. Zarinpal: `POST /pg/v4/payment/request.json` with merchant id, amount in **Rial** (`total Toman × 10`), callback URL `route('payments.callback', ['gateway' => 'zarinpal', 'order' => $order->id])`, description and metadata; a pending `payments` row stores the `authority` as `provider_ref`.
4. Customer pays on the gateway and returns to `GET /payments/callback/{gateway}/{order}`. `PaymentController@callback` resolves the gateway, rejects disabled/manual gateways, then calls `verify`.
5. Zarinpal verify: looks up the pending payment by authority, checks `Status=OK`, calls `POST /pg/v4/payment/verify.json` with the merchant id, Rial amount and authority. Only response codes `100` (verified) or `101` (already verified) count as success; `ref_id` becomes the payment reference. Failed/cancelled attempts mark the payment `failed`.
6. On verified result `ZarinpalGateway::verify()` stores gateway evidence with `status=verified_pending_settlement` on the canonical payment row (identified by order + provider + authority), then `PaymentController@callback` calls `OrderService::settleVerifiedPayment()`. Settlement commits the order transaction, promotes the same row to `verified`, updates the order/invoice and fulfils licenses/subscriptions. If settlement fails, evidence is kept with `settlement_error`, the customer sees an error (never success), the callback or `nexora:expire` can retry, and unsettled verified payments escalate after `PAYMENT_SETTLEMENT_TIMEOUT_HOURS` (default 24).
7. The customer is redirected to the thank-you page with a success or error flash message.

## Security rules

- Prices used for charging are read from the order record on the server (`$order->total`), never from request input.
- Manual/admin `markPaid` refuses empty references, duplicate references (unique per provider) and already-paid/refunded orders. It reuses only an unused placeholder payment row (matching provider, null `provider_ref`/`ref_id`) or creates a new verified row; pending gateway attempts are preserved and only unused placeholders are cancelled.
- Gateway credentials are read from `.env` only; nothing is stored in the database or editable in the admin panel.
- Online gateways can only be enabled through environment variables and a config cache rebuild — an admin-panel toggle cannot accidentally turn them on.

## Enabling Zarinpal checklist

1. Merchant ID from Zarinpal panel; set `PAYMENT_ONLINE_ENABLED=true`, `ZARINPAL_MERCHANT_ID=...`, `ZARINPAL_SANDBOX=true` first.
2. `php artisan config:cache`.
3. Create a test order, pay in sandbox, confirm the order becomes `paid` only after verify, a `verified` payment with `ref_id` exists, and a license is issued.
4. Switch `ZARINPAL_SANDBOX=false`, re-cache, repeat with a small real amount. Check the callback domain is allowed in Zarinpal's panel if required.

## Verification status in this build

- The Zarinpal integration follows the documented REST v4 endpoints and response codes, but **no live or sandbox payment was executed** (no merchant credentials available in the build environment). Treat online payments as untested until you complete the checklist above.
- The disabled-by-default paths (checkout without online payment, admin verified-payment recording, free order auto-fulfilment) are covered by automated tests.

## SMS and mail

- SMS abstraction: `App\Services\Sms\SmsManager`, `SmsDriver` interface and `LogSmsDriver`. `SMS_ENABLED=false` means nothing is sent; the log adapter writes to the application log for development. Add a new driver (e.g. Kavenegar, SMS.ir) under `app/Services/Sms/` and register it in `SmsManager` before enabling.
- Mail uses Laravel's mailer; with `MAIL_MAILER=log` messages are written to logs. Set SMTP values in `.env` to send real mail. In-app notifications (`user_notifications`) are always recorded regardless of mail/SMS configuration.


## v0.2.2 payment and refund state rules

- **Fulfillment vs payment:** partial refunds change only `payment_status=partially_refunded`; order `status` stays in its fulfillment flow, so remaining items can ship and valid return requests remain possible. A full refund sets `payment_status=refunded` and terminal `status=refunded`. Legacy orders with `status=partially_refunded` are normalized by migration while keeping their payment status.
- **Idempotent initiation:** `ZarinpalGateway::initiate()` locks the order row, reuses an active unpaid attempt within `PAYMENT_GATEWAY_ATTEMPT_MINUTES` (default 15) and cancels expired attempts before creating a new pending payment.
- **Locked verification:** `verify()` locks the order and pending payment, verifies authority/order/amount/currency, and rejects callbacks for unrelated orders or mismatched amounts.
- **Duplicate successful charges:** a second verified payment for an already-paid order becomes terminal `status=duplicate_charge` with `settlement_error=duplicate_payment_for_paid_order`. It is not marked refunded unless the provider confirms a refund. A verified payment for a cancelled/not-payable order or with an amount mismatch becomes `manual_review`. Both remain visible in reconciliation and the admin dashboard.
- **Admin resolution:** `POST /admin/orders/{order}/duplicate-payments/{payment}/resolve` (`admin.orders.duplicate.resolve`) either records a confirmed refund linked via `refunds.payment_id` (reference required, provider-unique) or dismisses the duplicate with a required `admin_resolution.note`. Dismissal does not create a refund.
- **Refund reference namespace:** refund references are unique per `(provider, reference)` across all orders. Provider defaults to `manual`; legacy duplicate references are renamed with a `#dup-{id}` suffix in the migration to preserve history while enabling the unique index.
- **Accounting definitions (dashboard):** gross paid = orders with `payment_status` in `paid, partially_refunded, refunded` (money actually received), completed refunds = sum of completed `refunds.amount`, net = gross − completed refunds, plus separate counts for partially refunded, fully refunded, pending, failed and duplicate-charge payments.
