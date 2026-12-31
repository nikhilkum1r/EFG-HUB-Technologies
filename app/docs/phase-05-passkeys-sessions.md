# Phase 05 — Passkeys & active sessions

**Status:** In progress (built and tested in code; passkey login still to be tried on a real phone and desktop) · **Milestone:** M2 · **Depends on:** Phase 04, decision D3 (passkey library — new dependency needs approval)

## Goal

Let customers add an optional passkey so they can log in with the device's fingerprint / Face ID, and see and end their active sessions.

## Sources

SPEC §4, §15 · MOU §4.3, §9 · PROP §3.B

## Tasks

### Passkeys (optional for the customer)
- [x] Choose and get approval for the passkey (WebAuthn) library (D3)
- [x] Register a passkey from the customer's security settings
- [x] Log in with a passkey (device fingerprint / Face ID through the OS)
- [x] Rename and remove passkeys
- [x] No raw biometric data is ever sent to or stored on the server
- [x] Passkey added / removed is recorded and the customer is notified by email

### Active sessions
- [x] List active sessions / devices (browser, IP, last activity)
- [x] Log out one session or all other sessions

## Acceptance criteria

- Passkey login works on a supported phone and desktop.
- Removing a passkey stops it from logging in (tests).
- Logging out other sessions ends them (tests).

## Out of scope

SMS OTP (SPEC §4 — excluded unless approved).

## Progress log

| Date | Note |
|---|---|
| 2026-12-02 | Phase file created (as "Account applications"). |
| 2026-12-05 | **Re-scoped (client request):** the application flow moved into Phase 04. This phase now holds passkeys and the active-sessions list, moved out of Phase 04. |
| 2026-12-13 | **Active sessions built.** `/account/security` (header: Security settings) lists where the customer is logged in (browser, IP, last activity) and ends one or all other sessions, audited; API `/api/v1/auth/sessions`. Fixed on the way: the password reset removed sessions by `user_id` alone, which could also sign out an admin with the same number; both now count only customer sign-ins. Passkeys confirmed as a client requirement (SPEC: "Optional device passkey authentication"). |
| 2026-12-13 | **Passkeys built** with `laravel/passkeys` 0.3.0 and `@laravel/passkeys` 0.4.1 (approved; D3). Add (password asked), log in from the login page, rename, remove (password asked); audited and emailed. Fingerprint/face stay on the device; only the public key is stored. "Remember me" is never set for passkey logins. Tested with a software authenticator; **not yet tried on a real device** (needs `localhost` or the live HTTPS domain). |
| 2026-12-13 | **Tested in the browser** on `localhost` with a software stand-in for the fingerprint reader: add, rename, passkey login, wrong password refused on removal, remove, removed passkey refused, log out one and all other sessions. Still to do: a real fingerprint/face on a desktop and a phone. |
