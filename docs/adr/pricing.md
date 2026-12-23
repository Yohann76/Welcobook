# ADR: Pricing

- Status: Accepted
- Date: 2026-12-23
- Replaces: the per-property tiers in `cdc.md` (€9.99 / €15.99 / €19.99)

## Context

Welcobook targets short-term rental hosts, mostly in France. Most of them manage only a few properties.
The product aims to stand out with a clear price for small hosts (`cdc.md`, section 7).

## Decision

The classic offer is a monthly recurring subscription, priced by number of properties:

| Properties | Price per month |
|---|---|
| 1 to 3 | €9.99 |
| More than 3 | €19.99 |

## Rationale

- **Easy to understand:** two tiers instead of one price per property count.
- **Good for small hosts:** adding a second or third property costs nothing more.
- **Fewer plan changes:** the price only changes when a host goes from 3 to 4 properties, which keeps the Stripe setup and limit checks simple.
- **Recurring billing:** the guides stay hosted and editable, so the service has ongoing costs and ongoing value.

## Consequences

- Two Stripe prices are needed.
- The 4th property requires the higher plan.
- Hosts with 2 or 3 properties pay less than in the previous tiers.
- There is no upper limit on the higher plan, so very large accounts (property managers) pay the same €19.99.

## Open questions

- Is the drag-and-drop builder included, or a paid option?
- Are prices shown with or without VAT?
- Is there an annual plan?
- What happens to a published guide when the trial ends without payment?
