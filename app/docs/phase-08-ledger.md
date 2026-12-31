# Phase 08 — Financial ledger & accounts

**Status:** In progress (built; the chart of accounts and currencies are provisional until the client confirms D5 and D6) · **Milestone:** M3 · **Depends on:** Phase 07, decisions D4 (money format), D5 (chart of accounts), D6 (currencies)

## Goal

A traceable double-entry ledger that is the single source of truth for every balance.

## Sources

SPEC §12 · MOU §5, §5.2, §7 · PROP §3.F

## Tasks

### Chart of accounts
- [x] Ledger accounts: e.g. company bank account (asset), customer liability per account, suspense/unmatched, adjustments
- [ ] Final chart approved by client's finance advisers (D5) before production

### Posting engine
- [x] One service posts journals: `journal_entries` + `journal_lines` (debit/credit, amount, currency, ledger account, customer account)
- [x] Rejects any journal where debits ≠ credits (per currency)
- [x] Fixed-precision amounts — no floats anywhere (D4)
- [x] Runs inside a DB transaction with row locks
- [x] Idempotency key so the same source can't post twice
- [x] Every journal links to its source (deposit, adjustment, reversal) and posting reference
- [x] Each journal records who posted and who approved — *deposits, adjustments and reversals need a second person (D7, provisional)*

### Immutability and corrections
- [x] Posted journals and lines cannot be updated or deleted (enforced in model + tested)
- [x] Reversal = new journal with opposite lines, linked to the original
- [x] Adjustment = new journal with mandatory reason, linked reference

### Balances
- [x] Balances calculated from journal lines only — no editable balance column
- [ ] Available, pending and held balances (holds reduce available, PROP §3.F) — *available and held done; pending comes with deposits (Phase 09)*
- [ ] Optional cached balance rebuilt from the ledger and verified by a check command

### Holds
- [x] Place hold (amount, reason), release hold — permission + audit

## Acceptance criteria

- Unbalanced journal is rejected (tests).
- Editing/deleting a posted entry fails (tests).
- Reversal returns balance to the previous value (tests).
- Balances equal sum of ledger lines (SPEC §17.11).

## Out of scope

Deposit intake and matching (Phase 09).

## Progress log

| Date | Note |
|---|---|
| 2026-12-02 | Phase file created. |
| 2026-12-13 | **Ledger built.** `LedgerService` is the only writer; journals are balanced per currency, posted once per key, and append-only (model + database triggers). Admin → Customers → Accounts: balances, statement, adjustment, reversal (Finance) and holds (Account Administrator). No cached balance, so no check command. Provisional chart: `1000` bank, `2000-<account>` customer, `2900` suspense, `5000` adjustments, per currency. No balance may go below zero. |
| 2026-12-13 | **Tested on the local site (MySQL)** with demo application APP-2026-000002: document checks and approval, credit, debit, reversal, hold, release, refused over-spends, the same form sent twice (posted once), two full-balance debits at once (one refused), and MySQL triggers refusing update and delete. Debits equal credits. |
| 2026-12-13 | Second-person approval added for manual adjustments and reversals: requested on the account page, approved or rejected by another person (`ledger.approve` / `ledger.reject`). |
