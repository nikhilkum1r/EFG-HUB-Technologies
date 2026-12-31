# Phase 07 — Application review & account activation

**Status:** Done (account number, payment reference and currency list are placeholders until D11 and D6) · **Milestone:** M3 · **Depends on:** Phase 04

## Goal

Admins review applications and KYC documents, decide, and activate approved accounts.

## Sources

SPEC §6, §8, §13.C · MOU §4.4, §4.7 · PROP §3.E

## Tasks

### Review
- [x] Application queue with filters (status, type, assigned reviewer, date)
- [x] Assign reviewer
- [x] View application data, documents and selfie side by side
- [x] Accept / reject each document with reason
- [x] Request corrected or additional documents (customer notified)
- [x] Internal review notes (never shown to customer)
- [x] Full review history on the application
- [x] Review-time indicator vs 2–3 business-day target (service target only)

### Customer follow-up (moved here from Phases 05 and 06)
- [x] Customer sees "More information required" with the staff message and which documents to replace
- [x] Customer replaces documents / corrects requested fields and resubmits (status Resubmitted)
- [x] Otherwise the submitted application stays read-only for the customer

### Decision
- [x] Approve / Decline / Put on hold — reason required
- [x] Only users with `applications.approve` permission can approve
- [x] All decisions audited

### Activation (on approval)
- [x] Approval recorded
- [x] Account created: unique account number, type, currency, opening date, status Active, unique payment reference (for deposits)
- [x] Customer notified (email + in-app: the status on the account page; a notification centre is Phase 10)
- [x] Customer sees the opened account on `/account` (balances and the full dashboard are Phase 10)

## Acceptance criteria

- Full review → approve → account active → customer sees dashboard (SPEC §17.8).
- KYC-only admin cannot approve if not permitted (tests).
- Declined application creates no account (tests).

## Out of scope

Financial features.

## Progress log

| Date | Note |
|---|---|
| 2026-12-02 | Phase file created. |
| 2026-12-05 | Depends on Phase 04 now (applications, KYC and signature are submitted there). Took over the customer's "More information required" → replace / resubmit loop from the former Phases 05 and 06. |
| 2026-12-13 | **Built.** Admin → Customers → Applications: queue with status, type, reviewer and date filters and a business-days indicator; one page with answers and documents side by side, accept / reject with reason, reviewer assignment, internal notes, history, signed PDF. Decisions: start / resume review, request more information, put on hold, approve, decline (each with its own permission, audited; document views are audited too). Approval needs every required document accepted and opens one Active account in a currency the admin picks (USD, EUR, CHF, GBP — placeholder for D6); account number `10` + application id, payment reference `PAY-XXXXXXXX` (placeholders for D11). Customer: asked-for steps and rejected documents become editable, accepted documents stay locked, and they sign again (a new signature record is added; the earlier one is kept) → Resubmitted. Emails: more information, approved, declined (the internal reason is never sent). Migration `create_application_review_and_accounts_tables`; live server also needs `php artisan db:seed --class=AdminRolesSeeder --force` and a queue worker restart. Note: replacing a rejected file deletes the old one (its decision stays in the audit log). |
