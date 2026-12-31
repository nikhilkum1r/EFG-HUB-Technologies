# Customer account API (/api/v1)

Signed-in customer only (Sanctum session cookie). Read-only for money: no endpoint changes a balance.
`timezone` is an IANA name (e.g. `Asia/Dhaka`, default UTC) that decides where a day starts and ends.

## Dashboard — GET `/account/overview`

`account` (null until one is open: `type_label`, `masked_number`, `currency`, `status_label`, `payment_reference`, `opened_at`),
`balances` (`available`, `held`, `pending`, `balance`), `latest_deposits` and `recent_activity` (5 rows each).

`pending` is money found on the company's bank statement, matched to the account and not yet approved.
A customer's "I have paid" note is never counted.

A row: `reference`, `description`, `type`, `direction` (`credit`|`debit`), `amount`, `date`, `status` (`confirmed`|`reversed`|`pending`).
Staff names and staff reasons are never returned.

## History — GET `/transactions`

Query: `type` (`deposit`|`adjustment`|`reversal`), `from`, `to` (`YYYY-MM-DD`), `timezone`, `page`.
Returns `currency`, `pending` (first page without date filters), `transactions` (15 a page), `page`, `last_page`, `total`.

## Statement — GET `/statements`

Query: `from`, `to` (required, at most one year apart), `timezone`. Returns a PDF. `404` without an account; `422` on a bad period.

## Notifications

- GET `/notifications` → `unread`, `notifications` (newest 50: `id`, `title`, `body`, `link` = a SPA route name, `tone` = `success`|`warning`|`danger`|`info`, `read`, `created_at`).
  Accepted documents are combined into one unread entry
- POST `/notifications/read` — all read
- POST `/notifications/{id}/read` — one read

## Profile

- GET `/profile` → `name`, `email`, `customer_number`, `phone`, `line1`, `line2`, `city`, `postal_code`, `country`
  (until first saved, filled from the application)
- PUT `/profile` — `phone`, `line1`, `line2`, `city`, `postal_code`, `country` (2-letter). Name and email cannot be changed here.
  Audited (which fields changed, not the values); the customer is told by email.
- PUT `/profile/password` — `current_password`, `password`, `password_confirmation` (same rules as sign-up). Ends every other login.
