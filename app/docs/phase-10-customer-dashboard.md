# Phase 10 — Customer dashboard, statements & notifications

**Status:** In progress · **Milestone:** M3 · **Depends on:** Phases 08, 09

## Goal

A professional, read-only customer dashboard built from ledger data, with statements and notifications.

## Sources

SPEC §2.B, §9, §11 · MOU §4.6, §6 · PROP §3.D, §3.G

## Tasks

### Dashboard
- [x] Customer name, account status, masked account number, account type, currency
- [x] Available, pending and held balances — from the ledger only
- [x] Latest confirmed deposits
- [x] Recent activity
- [x] Application and KYC status (before activation)
- [x] Mobile-first layout for PWA

### Transactions
- [x] Transaction history: reference, description, type, amount, date, status
- [x] Clear badges for Confirmed, Pending and Reversed
- [x] Filters by date and type; pagination

### Statements
- [x] Monthly / date-range statement as PDF (opening balance, entries, closing balance)
- [x] Download from portal; generated from ledger

### Notifications
- [x] In-app notification centre + email
- [ ] Events: registration, email verification, application submitted, documents requested, document decision, application approved/declined, account activated, deposit confirmed, account status change — *all built except account status change: an account can only be Active until Phase 11 adds restrict/close*

### Profile and security
- [x] Edit contact details (sensitive changes audited)
- [x] Change password; links to passkeys and active sessions (built in Phase 05)

### Read-only enforcement (SPEC §11)
- [x] No customer routes or actions exist for withdrawal, transfer, payment-out, balance edit or posted-record edit
- [x] Route-list test confirms no such customer endpoints exist

## Acceptance criteria

- Dashboard balances match the ledger (SPEC §17.11).
- Statement generated correctly (SPEC §17.12).
- Withdrawal/transfer attempts are impossible from the backend (SPEC §17.13, tests).

## Out of scope

Any customer-initiated money movement.

## Progress log

| Date | Note |
|---|---|
| 2026-12-02 | Phase file created. |
| 2026-12-14 | Built: dashboard, transaction history with filters, PDF statements (month or up to a year), notification centre + emails, profile (contact details, password), read-only route test. Customer API in docs/api/account.md. Contact details are kept on the user, so the signed application is not changed. Browser check used the demo account’s real data fed into the pages; a signed-in run by hand is still to do. |
