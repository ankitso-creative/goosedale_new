# Pending payment and refund integration

> Source: E:\xampp\htdocs\well-known. Modules: application\modules. Authoritative SQL: C:\Users\pc\Downloads\goosedale_event (2).sql. Laravel target: E:\xampp\htdocs\goosedale_new, database goosedale_laravel. No legacy records imported.

## Provider evidence in the active source files

| Transaction path | Provider/code evidence | Record/reference |
| --- | --- | --- |
| Older booking card flow, Order::index and secure redirects | Bundled Worldpay client creates an order and stores its orderCode | tbl_order.transaction_id |
| Admin manage_orders::refund_amount | Bundled Worldpay refundOrder using the saved transaction reference and requested amount; source sets REFUND on success | tbl_order.payment_status |
| Alternative booking card flow, Cybercource::index/thank_you/pending_pay | Cybersource Secure Acceptance request/response flow | Booking/session transaction fields |
| Stripe::customSession/success and pending_pay/pending_success | Stripe Checkout for initial/balance payments | Booking/session transaction fields |
| Drinks_order::create_stripe_checkout/payment_success | Stripe Checkout for separate drinks orders | tbl_drinks_orders transaction_id/payment_status/paid_on |
| Cheese_board_payment::checkout/complete/success/webhook | Stripe Checkout/session/payment-intent verification, draft locking and GBP checks | tbl_cheese_board_checkout stripe_session/payment_intent/menu_id/amount_pence |
| Manual booking and bank-payment actions | Offline bank-transfer ledger entries; no gateway transaction | BANK TRANSFER PENDING / DEPOSIT / SUCCESS |

These are executable source paths, not proof that every historical transaction used the same provider. The tbl_order schema has no provider discriminator and several generations of gateway code coexist. A transaction_id alone is insufficient to choose a refund gateway safely. Front-end/live routing and transaction records need reconciliation with the user's provider accounts before adapters are enabled. Historical suffixed/backup controllers are excluded.

## Implemented boundary

PaymentGateway (app/Services/Payments) accepts the provider transaction reference, integer pence and an idempotency key, and returns a typed RefundResult. AppServiceProvider currently binds only DisabledPaymentGateway. RefundService validates the booking and recorded-paid bound, then refuses execution. The admin refund POST route is authenticated, validated and throttled. No provider calls, simulated successes or refund status writes occur. Changing configuration alone cannot turn execution on.

config/payments.php and .env.example hold provider/mode and empty Worldpay, Stripe and Cybersource credential placeholders. No source keys were copied into Laravel, documentation or defaults. Configure secrets only in the ignored local/server .env. No gateway SDK was installed or downgraded during the PDF/QR work.

## Required before execution can be enabled

1. Confirm provider and product/API generation for each transaction type. Verify merchant ownership, currency, original transaction reference and capture/settlement state using the sandbox.
2. Define and approve a payment/refund ledger and explicit provider mapping for historical records. Include amount in pence, original transaction, unique request/idempotency key, provider reference, lifecycle state, actor and timestamps. Never infer provider only from a generic payment_method integer.
3. Implement the selected adapter with approved maintained libraries or established HTTP APIs, verified TLS, bounded timeouts/retries and no secret logging. Check signatures with the provider's established library and confirm webhook event ownership/replay handling.
4. Preserve the intent of the legacy requested-amount refund. Reconcile paid, previous refunds and remaining refundable amount. The source marks the whole booking REFUND even for a partial request; partial/full status semantics require confirmation before porting that behavior into a real financial ledger.
5. Require an authorized explicit admin request and idempotent processing. Record pending/failure accurately; update refund/payment state only after a verified provider result. Never fake successful API responses.
6. Test success/failure/pending/duplicate requests, partial/full refunds, stale records, currency mismatch, timeouts/retries and webhook ordering entirely in sandbox. Reconcile totals and perform acceptance testing before a separately approved live enablement.

Source hardcoded credentials are not reused. Existing local email/payment tests do not contact payment providers. Payment checkout/webhooks and real refunds remain deferred by explicit user instruction; other admin migration work continues independently.
