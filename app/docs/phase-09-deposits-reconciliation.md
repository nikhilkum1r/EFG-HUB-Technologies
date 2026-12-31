# Phase 09 — Deposits & reconciliation

**Status:** In progress · **Milestone:** M3 · **Depends on:** Phase 08, decisions D7 (maker–checker), D8 (CSV format)

## Goal

Record real bank transactions from the company's bank statement, match them to customers, and post confirmed deposits to the ledger. **No bank API** — data enters through admin entry or statement file import only.

## Sources

SPEC §10, §12 (reconciliation), §13.E · MOU §5, §5.1, §7 · PROP §3.F

## Tasks

### Customer side
- [x] Deposit page shows the company beneficiary bank details and the customer's unique payment reference
- [x] Customer can optionally say "I have paid" (amount, date) — creates an *Awaiting deposit / Pending bank confirmation* record only, **never a credit**
- [x] Optional receipt upload, stored privately, clearly marked as *not proof* of payment

### Recording bank transactions (staff)
- [x] Manual entry: bank transaction ID, amount, currency, value date, payer name, reference text
- [ ] CSV statement import (if D8 = yes): upload, preview, confirm; import history kept — not built: manual entry only until D8 is answered
- [x] Bank transaction ID unique — a duplicate is rejected, never credited twice
- [x] Every entry/import audited

### Matching
- [x] Auto-match by payment reference (and amount/currency check)
- [x] Unmatched queue: *Received but unmatched*
- [x] Manual match to a customer account with reason
- [x] Reject / mark not matched with reason

### Approval and posting
- [x] Deposit statuses: Awaiting deposit, Pending bank confirmation, Received but unmatched, Under review, Confirmed and posted, Rejected or not matched, Reversed or returned
- [x] Maker–checker (if D7): the user who records/matches cannot approve the same item
- [x] On approval → ledger posting (Phase 08) → status *Confirmed and posted* → customer notified
- [x] Posted deposits labelled "Bank-verified deposit"; manual adjustments labelled separately (MOU §5.1)

### Reversals and returns
- [x] Reverse/return a posted deposit through a linked reversal journal with reason

### Reconciliation
- [x] Daily reconciliation: bank statement total vs ledger bank account vs customer liabilities
- [x] Differences listed for investigation
- [x] Reconciliation approval by authorised user
- [x] Daily reconciliation report (screen + export)

## Acceptance criteria

- A deposit is confirmed only after a staff-recorded bank transaction is matched and approved (SPEC §17.9–10).
- Duplicate bank transaction ID cannot create a second credit (tests).
- A customer receipt alone never changes any balance (tests).
- Same user cannot record and approve when maker–checker is on (tests).

## Out of scope

Bank API, host-to-host, live feeds (MOU §5).

## Progress log

| Date | Note |
|---|---|
| 2026-12-02 | Phase file created. |
| 2026-12-13 | Built with provisional choices: D7 = a second person approves every deposit and every reconciliation; D8 = manual entry only. Auto-match uses the payment reference and the currency; the amount is checked by the approver. Manual adjustments and reversals were one-person actions at first (changed the same day, see below). An "I have paid" note that never arrives could not be dismissed at first (added 2026-12-14). Tests: `tests/Feature/Admin/DepositTest.php`, full suite 288 passed. Browser check on local: admin screens (record, reject, reconciliation list) and the customer deposit page with sample data; two-person approval is covered by tests only. |
| 2026-12-13 | Manual adjustments and every reversal (adjustment or deposit) are now requested by one person and posted only when another approves (`ledger_requests`). The requester can withdraw; holds stay one-person. Full suite 289 passed. |
| 2026-12-13 | A rejected transaction can be reopened and corrected (the corrector counts as recorder, so another person approves); IBAN check digits are verified when bank details are saved, and the audit log now keeps the old and new pay-in number (it was hidden by the IBAN redaction). Deposits page layout reworked. Full suite 290 passed. |
| 2026-12-13 | Deposit page now shows the customer's "I have paid" note and receipt, warns when the payer name differs from the account names, asks for confirmation before approving, and shows a history from the audit log. Full suite 291 passed. |
| 2026-12-13 | Admin times are stored in UTC and shown in the staff member's browser zone (`viewer_timezone` cookie); banner start/end times are typed in that zone too. Full suite 294 passed. |
| 2026-12-14 | Staff with `deposit.reject` can dismiss an unpaid "I have paid" note with a reason; no balance changes and the customer sees it as not matched. Full suite 295 passed. |
| 2026-12-14 | Native and jQuery UI date pickers replaced by Flatpickr (approved new dependency) in the admin and customer pages. Full suite 295 passed. |
