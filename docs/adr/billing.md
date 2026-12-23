# ADR: Trial and subscription billing

- Status: Accepted (grace period and builder access are defaults to confirm)
- Date: 2026-12-23
- Related: [pricing](pricing.md)

## Decisions and rationale

| Choice | Why |
|---|---|
| Stripe with Laravel Cashier | Keeps subscriptions in sync through maintained code instead of our own integration. |
| Stripe Checkout and customer portal | No card data touches our server; plan changes, cancellation and invoices need no custom screens. |
| 14-day trial without a card, stored on the user | A host can try the product before entering payment details. |
| The trial has the limit of the 1-to-3 plan | It matches the classic offer. A fourth property needs the higher plan. |
| 7-day grace period, then published guides are suspended | Travellers may be staying right now; the host gets time to react. |
| Access is kept while Stripe retries a failed payment | A declined card should not take a guide offline at once. |
| `BILLING_ENABLED` switch, off by default | Nobody is limited or suspended before Stripe is configured. |
| The webhook refuses every call without a signing secret | Cashier alone would accept unsigned events, so anyone could forge a subscription. |
| Deleting an account deletes the Stripe customer first | A deleted host must never keep being charged. |
| The builder is included in every plan | No paid option has been decided. |

All durations, limits and prices are in `config/billing.php`.

## Stripe setup

1. Create two monthly prices and set `STRIPE_PRICE_STANDARD` and `STRIPE_PRICE_UNLIMITED`.
2. Set `STRIPE_KEY`, `STRIPE_SECRET` and `STRIPE_WEBHOOK_SECRET`.
3. Point a webhook at `/stripe/webhook` with `customer.subscription.created`, `customer.subscription.updated`,
   `customer.subscription.deleted`, `customer.updated`, `customer.deleted` and `invoice.payment_failed`.
4. In the dunning settings, **cancel** the subscription after the last failed retry.
5. Configure the customer portal (plan switching between the two prices, cancellation, invoices).
6. Set `BILLING_ENABLED=true`.

Before step 6, check the trial end dates of existing accounts: an account whose trial ended more than
7 days ago is suspended as soon as billing is enabled.

## Known limits

- A host who downgrades in the Stripe portal keeps their extra properties online; they only cannot add more.
- Two Checkout pages completed in parallel would create two subscriptions.
