> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Security

**Audience:** everyone

Never report a security problem in an issue, a discussion or this wiki.

- Read [SECURITY.md](https://github.com/APESCIC/MyAPES.Account/blob/main/SECURITY.md)
- Report privately: https://github.com/APESCIC/MyAPES.Account/security/advisories/new

## Operational secrets (names only)

Administrators and operators: which secrets are entered in Admin versus which stay in the server `.env` is listed in [`docs/secrets-inventory.md`](https://github.com/APESCIC/MyAPES.Account/blob/main/docs/secrets-inventory.md). That inventory contains **names and locations only** — never secret values.

On live Cloudron, set the communications@ mailbox password in **Admin → Security → Keys and secrets** (enter, Test, save). `/app/data/shared/.env` is for true server-only keys (`APP_KEY`, `INBOUND_MAIL_TOKEN_KEY`, OIDC, database, …) and is only an emergency fallback for the mailbox password.

The staff OIDC client secret (`OIDC_CLIENT_SECRET`) is **not** enterable in Admin. It lives only in Cloudron (User Directory → OpenID) and the app’s Cloudron environment — no Herd copy (decided by Bambie, 23 Nov 2026). Staff access comes from Cloudron OIDC groups only. `MYAPES_DIRECTORY_SOURCE` is `oidc` (directory lookup was removed in v0.86.0).

## Admin → Security (v0.80.0)

Administrators with Security permissions can open:

- **Overview** — counts for two-factor, passkeys, suspended accounts and recent security events (names and counts only).
- **Audit log** — filter by actor, subject, event type and date; export is audited; secret values are never shown.
- **Access** — groups, roles and the permission catalogue (moved here from People).
- **Keys and secrets** — operator-entered secrets (step-up still required).
- **Sign-in policy** — temporary-password lifetime, telephone PIN length bounds and staff two-factor requirement.

## Staff Cloudron OIDC emergency access

If Staff Login is down or the production OpenID client is lost, follow [[Staff OIDC emergency access|Staff-OIDC-emergency-access]] (Cloudron status, `cloudron exec` with `myapes:auth-check` / maintenance, release rollback, do-not-delete client note, and four-step recreate without secret values). APES IT Administrator owns Cloudron access. Private ops: [APESCIC/.github-private#56](https://github.com/APESCIC/.github-private/issues/56).

## DPIA notes

- Profile matching and account linking (v0.81.0): [`docs/dpia/profile-matching-and-account-linking.md`](https://github.com/APESCIC/MyAPES.Account/blob/main/docs/dpia/profile-matching-and-account-linking.md) — DOB/postcode/address matching, staff review, link/unlink, mitigations for enumeration. Guide: [[Profile matching and account linking|Profile-matching-and-account-linking]].
