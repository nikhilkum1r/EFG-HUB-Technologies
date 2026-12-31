# Deposits API (customer)

Signed in (`auth:sanctum`). Nothing here changes a balance: a deposit is credited only after staff record it from the bank statement and a second person approves it.

- GET `/api/v1/deposits` → `{ account: { account_number, payment_reference, currency } | null, bank_details: { bank_beneficiary, bank_name, bank_iban, bank_bic } | null, deposits: [{ id, amount, currency, date, status, status_label }] }`
- POST `/api/v1/deposits` (multipart) `{ amount, paid_on, receipt? }` — "I have paid". Receipt JPG/PNG/PDF up to 5 MB, stored encrypted; it is not proof of payment. `403` without an open account.

Statuses: `pending_bank_confirmation`, `confirmed` (shown as "Bank-verified deposit"), `reversed`.
