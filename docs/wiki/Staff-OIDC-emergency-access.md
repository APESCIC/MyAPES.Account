> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Staff OIDC emergency access

**Audience:** APES IT Administrator and operators  
**Purpose:** recover staff sign-in when Cloudron OpenID Connect is down or the OIDC client is lost — without a standing web break-glass login.

Private ops notes (internal): [APESCIC/.github-private#56](https://github.com/APESCIC/.github-private/issues/56).

This runbook names **no secret values**. The public client ID may be named. The client secret lives only in Cloudron (User Directory → OpenID) and the app’s Cloudron environment config.

## Ownership

- **APES IT Administrator** owns Cloudron access, the OpenID client, and app environment keys.
- There is **no** standing web break-glass password or shared admin account for MyAPES Account.

## 1. Check Cloudron status

1. Open the Cloudron dashboard and confirm the **MyAPES Account** app is running.
2. Confirm **User Directory** / OpenID is healthy (users can sign in to other Cloudron apps).
3. On the public site, open `https://myaccount.myapes.me.uk/healthz` and note `version`, `release` and overall status.
4. Try Staff Login once with a **Cloudron test account**. If Cloudron itself is down, fix Cloudron first — do not recreate the OIDC client.

## 2. Maintenance and auth checks (`cloudron exec`)

With Cloudron CLI access to the MyAPES Account app (APES IT Administrator only):

```bash
# Put the app in maintenance (message required by the admin console; CLI uses Laravel’s store)
cloudron exec --app myaccount.myapes.me.uk -- php artisan down --render="errors::maintenance"

# Confirm OIDC discovery, scopes and directory source (no secrets printed)
cloudron exec --app myaccount.myapes.me.uk -- php artisan myapes:auth-check

# Bring the app back
cloudron exec --app myaccount.myapes.me.uk -- php artisan up
```

Prefer **Admin → System → Maintenance** when an administrator who already has a session can reach it (`admin.maintenance.manage`). Use CLI only when Staff Login itself is unavailable.

## 3. Roll back a release

Deploys are **forward-only** for the database. To undo a bad release:

1. Identify the last known-good **published** tag (GitHub Releases).
2. Redeploy that tag through GitHub Actions only:  
   `gh workflow run deploy-cloudron.yml --ref vX.Y.Z` then `gh run watch <id> --exit-status`.
3. Confirm `/healthz` shows the rolled-back `version` and merge commit as `release`.

Do not use a local Cloudron CLI upload or an unpublished tag. See [[Release and Cloudron deploy|Dev-Release-and-Cloudron-deploy]] and [SECURITY.md](https://github.com/APESCIC/MyAPES.Account/blob/main/SECURITY.md).

## 4. Do not delete or regenerate the OIDC client

The production OpenID client is:

| Field | Value |
| --- | --- |
| Name | MyAPES Account |
| Client ID | `cid-af8160976eeedcf4c67302def751c9ad` |
| Where | Cloudron → User Directory → OpenID |

**Do not delete or regenerate this client.** Either action stops all staff sign-in. It was created by hand (the LAMP package has no `oidc` addon), so reinstalling the Cloudron app will **not** recreate it.

## 5. Recreate the client (only if it is lost)

Use this four-step recreate **only** when the client is confirmed missing. Walk through with APES IT Administrator before touching production. Never paste the new secret into chat, issues, pull requests or git.

1. In Cloudron → User Directory → OpenID, create a client named **MyAPES Account** with the single callback `https://myaccount.myapes.me.uk/staff/auth/callback` and ID token signing **RS256** (EdDSA is also accepted by the app’s discovery checks).
2. Put the new client ID and secret into the app’s Cloudron environment config as `OIDC_CLIENT_ID` and `OIDC_CLIENT_SECRET` (and ensure `OIDC_ISSUER` / `OIDC_REDIRECT_URI` match production). Do not store a second copy outside Cloudron + app env.
3. Restart the MyAPES Account app so it reloads the environment.
4. Test Staff Login with a Cloudron test account, then run `php artisan myapes:auth-check` via `cloudron exec`.

Update the client ID recorded above and in private ops when a recreate succeeds.

## Related

- [[Security]]
- [[Release and Cloudron deploy|Dev-Release-and-Cloudron-deploy]]
- [[Roles and access|Roles-and-access]]
- [Secrets inventory (names only)](https://github.com/APESCIC/MyAPES.Account/blob/main/docs/secrets-inventory.md)
- Private ops: [APESCIC/.github-private#56](https://github.com/APESCIC/.github-private/issues/56)
