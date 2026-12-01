# Local development with Laravel Herd

Laravel Herd (Pro) on Windows is the **only supported local development setup** for MyAPES Account. The repository runs as its own Herd site, with its own hostname, database and Vite port, so it can run alongside other APESCIC projects.

The project's settings (PHP, database, Node, hostname and port) are in [`herd/profile.md`](herd/profile.md). The demo data and test logins are in [`herd/demo-data.md`](herd/demo-data.md).

## Prerequisites

- Windows 10 or 11 with [Laravel Herd for Windows](https://herd.laravel.com/windows) and a Herd Pro licence (for the MySQL service and the mail catcher).
- In Herd: PHP 8.4 installed (`herd php:install 8.4` if it is missing), a **MySQL 8.4** service on port 3306 (Herd > Services), and Node.js turned on with Node 22 (`herd node:install 22`). Herd's own PHP, Composer, MySQL and Node are all you need; do not install separate copies for this project.
- npm 11.10 or newer in Herd's Node 22, which ships an older npm. Upgrade it once from PowerShell:

  ```powershell
  . .\scripts\herd-env.ps1     # Herd's PHP 8.4, Composer, MySQL client and Node 22 first on PATH
  npm install -g npm@11
  ```

- Nothing else may use port 80, 443 or 3306 (see [Common fixes](#common-fixes)).

## 1. Clone and link

Clone the repository anywhere, for example under `Documents\GitHub`, and link it to Herd from the clone:

```powershell
git clone https://github.com/APESCIC/MyAPES.Account.git
cd MyAPES.Account
herd link myapes-account
herd isolate 8.4 --site=myapes-account
```

Herd serves it at `https://myapes-account.test` from the `public/` folder, on PHP 8.4, with Herd's own trusted certificate (`herd secure myapes-account`); `http://` redirects to it. The setup script below does the link, the PHP pin and the certificate for you if they are missing.

## 2. Run the setup script

From the clone, in PowerShell:

```powershell
composer setup
# or: powershell -ExecutionPolicy Bypass -File .\scripts\herd-setup.ps1
```

[`scripts/herd-setup.ps1`](../scripts/herd-setup.ps1):

1. checks Herd is running and that its PHP, extensions, Composer, Node, npm and MySQL match the profile
2. links the site, pins it to PHP 8.4 and secures it for HTTPS if that is not done yet
3. copies `.env.example` to `.env` if `.env` is missing (it never overwrites an existing `.env`), warns about values that differ from the profile, and generates `APP_KEY`
4. runs `composer install` and `npm ci`
5. creates the `myapes_account_local` database if it does not exist, then runs the migrations
6. asks whether to load the demo data (`-Demo` loads it without asking, `-NoDemo` skips it)
7. builds the frontend (`-SkipBuild` skips it) and checks `https://myapes-account.test/healthz`

It is safe to run again at any time. It only touches this site link, this folder and the `myapes_account_local` database, and refuses to continue if `APP_ENV` is not `local` or the database name does not end in `_local`.

The first `composer install` with Herd's PHP can take several minutes while Windows scans the new PHP build and `vendor`; later runs are quick.

## 3. Load or reset the demo data

```powershell
composer demo:seed    # add or refresh the demo data
composer demo:reset   # wipe myapes_account_local, migrate and reload the demo data
```

Both commands give the same data every time. They refuse to run unless `APP_ENV=local`. See [`herd/demo-data.md`](herd/demo-data.md) for what is included and the test logins.

### Developer sign-in (local only)

On local Herd, Developer sign-in is on by default: when `APP_ENV=local` and `QA_LOGIN_ENABLED` is unset (or true), `/login` and `/staff/login` show an amber **Developer sign-in** panel (tagged Local only). `composer setup` / `scripts\herd-setup.ps1` upserts `QA_LOGIN_ENABLED=true` on every run and always seeds `LocalQaSeeder` after migrate (even with `-NoDemo`), so the fake profiles exist without full demo data. Choose an account type or common stack to sign in in one click. The amber **QA pill** in the user dock switches profile in place and offers **Sign out of QA**. `/qa` is the same panel as a fallback. QA accounts have random unknown passwords — use the panel, not the password form. Set `QA_LOGIN_ENABLED=false` locally only if you need to debug with it off. Leave the flag unset on Cloudron; the feature is off in testing, staging and production.

Real Cloudron staff sign-in (OpenID Connect) is **not** set up on Herd: there is no local OIDC client, and `OIDC_*` values stay empty locally (decided by Bambie, 23 Nov 2026). Use Developer sign-in and the QA role switcher to exercise staff, admin, volunteer and student roles. PHPUnit covers OIDC groups, UserInfo, refresh and revocation with `FakeOidcIdentityProvider`. Live Cloudron sign-in is verified only on production with Cloudron test accounts.

## 4. Live preview

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\preview.ps1                 # start
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\preview.ps1 -StopDevServer  # stop
```

[`scripts/preview.ps1`](../scripts/preview.ps1) is the live preview gate. It loads the latest code, checks Herd serves it on PHP 8.4, then starts the Vite dev server on `https://myapes-account.test:5175` with Herd's Node 22 and Herd's site certificate, in the background with no window on the taskbar. Vite's output goes to `storage/logs/vite-dev.log` (git-ignored). Running it again reuses the Vite that is already running, so there is never a second copy. `-StopDevServer` stops this project's Vite only and removes `public/hot`, so the pages fall back to the built assets.

Herd's nginx serves the pages, so keep Herd running. Open `https://myapes-account.test`: saving a Blade template, CSS or JavaScript file, or a route or app file, reloads the browser or swaps the change in without a rebuild.

Vite, its live-reload connection and `public/hot` all use the host name from `APP_URL` (`myapes-account.test`), never an IP address. Herd's hosts entry makes the name resolve; nothing else needs setting up.

For the queue listener and a log tail as well, run `composer run dev` in a terminal. It reuses the Vite the gate started; stop it with `Ctrl+C`.

`npm run build` writes the production assets to `public/build`; the site uses them whenever the dev server is not running.

## Command line

Herd's global PHP and Node defaults can differ from this project's (PHP 8.4, Node 22). In a PowerShell session, dot-source [`scripts/herd-env.ps1`](../scripts/herd-env.ps1) to put the right ones first on `PATH`, or use `herd php ...` and `herd composer ...`, which follow the site's PHP pin.

## Tests

```powershell
composer test          # PHPUnit on in-memory SQLite; never touches myapes_account_local
npm run test:frontend  # Node tests
composer pre-merge     # release metadata, build and tests, as CI runs them
composer pre-pr-verify # pre-merge, then the Herd setup; -Fresh also runs demo:reset
```

### Web push browser smoke (local Herd only)

`npm run test:push-smoke` uses Playwright against `https://myapes-account.test`. It checks that the dashboard does not call `Notification.requestPermission` on load, then subscribes and unsubscribes on Account → Privacy → Notifications. CI skips it unless you opt in.

1. Install Chromium for Playwright once: `npx playwright install chromium`
2. Configure VAPID keys locally (`.env` or Admin → Keys and secrets) and run the live preview gate so the site is up.
3. Run:

```powershell
$env:MYAPES_PUSH_SMOKE = '1'
npm run test:push-smoke
```

Without `MYAPES_PUSH_SMOKE=1`, or when the Herd site is unreachable, the script exits 0 with a skip message.

## Mail

Every email goes to Herd's mail catcher (SMTP `127.0.0.1:2525`); read it in **Herd > Mail**. Nothing is delivered.

## Keys and secrets and Integrations (locally)

Exercise Admin → Settings → **Keys and secrets** and **Integrations** on Herd without putting any secret in the repository, chat or issues.

**Never commit** secrets. **Never paste** Vault or production values into chat, issues, pull requests or commits. Production Vault and live Keys and secrets stay on Cloudron only. Inventory of names: [secrets-inventory.md](secrets-inventory.md).

1. Keep secrets in the **machine-local** `.env` (copied from `.env.example`; never overwrite a filled `.env` from the repo) **or** type them only into Admin on this machine.
2. **Keys and secrets — mailbox password (UI only):** sign in as the local QA Admin, open Admin → Settings → Keys and secrets, type a **dummy** IMAP password if you only need to check the form, press **Test** if you have a reachable mailbox, then save. Leave the box blank to keep a saved value. Clearing falls back to `INBOUND_MAIL_IMAP_PASSWORD` in the local `.env` if set. For the Herd reply loop below you usually do **not** need a real IMAP password.
3. **Integrations — TinyMCE:** leave empty locally (description fields fall back to plain text) or paste a non-production key into Admin / local `.env` only.
4. **Integrations — reCAPTCHA:** use Google’s published **test** site and secret keys for local forms only, or leave unset so forms skip reCAPTCHA in local. Press **Test connection** on Integrations when you have typed keys.
5. Automated coverage: PHPUnit suites under `tests/Feature/Admin` (Keys and secrets, Integrations) and the inbound/Herd tests listed in [mail.md](mail.md#tests) — point new work at those rather than committing fixtures with secrets.

## Replies by email

Ticket and case replies by email ([`mail.md`](mail.md#replies-by-email)) can be tried locally in two ways. Live Cloudron still uses Keys and secrets as the primary mailbox-password path ([mail.md](mail.md#cloudron-mailbox-runbook)); this section is local/Herd only.

### Without a mailbox

Write a reply to a file and feed it in:

```powershell
php artisan inbound-mail:key --enable     # once: writes INBOUND_MAIL_TOKEN_KEY and turns replies on in .env
php artisan tickets:inbound-sample T12 owner@example.org --body="It works now."
php artisan tickets:inbound-ingest storage\app\inbound-samples\reply-T12-<time>.eml
```

You can also save a real reply from Gmail or Outlook as `.eml` and ingest that. Set `INBOUND_MAIL_REQUIRE_AUTH=false` in `.env` if the saved file has no `Authentication-Results` header.

### The whole loop with Herd (preferred) or Mailpit

From v0.63.2 the app reads Herd's mail catcher through `herd mail:list`, `mail:show` and `mail:delete` (`INBOUND_MAIL_DRIVER=herd`). Set `MAIL_USERNAME=myapes-account` in `.env` (see `.env.example`) so this project's SMTP mail lands in its own Herd mailbox. Mailpit remains the fallback if Herd mail commands are unavailable.

```dotenv
MAIL_PORT=2525
MAIL_USERNAME=myapes-account
INBOUND_MAIL_DRIVER=herd
```

```powershell
php artisan config:clear
php artisan inbound-mail:key --enable
composer demo:reset
php artisan tickets:inbound-loop-check
```

`herd` and `mailpit` only work with `APP_ENV=local` (or `testing`). The Cloudron deploy refuses any driver but `imap` (`myapes:inbound-mail:preflight`).

1. Sign in with the QA Admin account and, as staff, add a public message to a demo ticket or case. Its emails land in Herd > Mail with a `communications+t…` Reply-To and a `[MYAPES-T-12]` subject tag.
2. Open **Admin → Email Templates → Inbound**. The **Local test replies** panel lists the latest 20 ticket and case emails from Herd (or Mailpit).
3. Under **Reply as client**, choose the email, type the reply, optionally pick a variant, and press **Send reply**.
4. On **Admin → Email Templates → Import**, press **Fetch now** (or use the panel's Fetch replies now). The reply appears on the ticket marked **by email**; held mail stays on the Import monitor queue.

```powershell
php artisan tickets:inbound-reply-as --latest=T12 --body="It works now."
php artisan tickets:inbound-poll
php artisan tickets:inbound-loop-check
```

Optional Mailpit fallback: `MAIL_PORT=1025`, `INBOUND_MAIL_DRIVER=mailpit`, `INBOUND_MAIL_MAILPIT_URL=http://127.0.0.1:8025`.

## Several APESCIC projects side by side

Every APESCIC repository is its own Herd site:

- its own link and so its own `.test` hostname
- its own database (this one is `myapes_account_local`)
- its own Vite port (this one is 5175, set with `VITE_PORT` in `.env`)
- its own PHP pin (this one is 8.4)

nginx (80 and 443) and MySQL (3306) are shared. Each project starts and stops its own Vite; this project's `-StopDevServer` never touches another project's dev server.

## Common fixes

- **Wrong PHP version:** the preview gate stops and says so. Pin the site with `herd isolate 8.4 --site=myapes-account`.
- **Port 80 or 443 in use:** another web server is running (IIS or another local stack). Stop it, or find it with `netstat -ano | findstr :80`, then restart Herd.
- **Port 3306 in use:** another MySQL is running. Stop it, then start Herd's MySQL service (Herd > Services).
- **Herd lists its MySQL service as stopped, but the site works:** Herd's status can lag after a restart. If the database misbehaves, restart the service in Herd > Services.
- **Port 5175 in use:** if it is this project's Vite, the preview gate reuses it. If another program holds the port, the gate says which one; close it, or set a different free `VITE_PORT` in `.env` (and tell the team, so the port stays unique).
- **Vite did not start:** the gate shows the end of `storage/logs/vite-dev.log`; the whole file has Vite's output.
- **`myapes-account.test` does not resolve:** run `herd status`, and check `herd links` lists `myapes-account`. Herd's helper service writes the hosts entry; restart Herd if it is missing.
- **`php` or `node` is the wrong version:** dot-source `scripts\herd-env.ps1`, or use `herd php` and `herd composer`.
- **Unstyled pages:** start Vite with `scripts\preview.ps1`, or run `npm run build`. A `public/hot` file whose scheme does not match the page (plain HTTP while the page is HTTPS) also unstyles the pages, because browsers block the mixed content; `scripts\preview.ps1` rewrites `public/hot` from the profile, and `-StopDevServer` removes it.
- **Invalid certificate in the browser:** Herd regenerates its local CA when it is updated or reinstalled, and every `.test` certificate becomes untrusted until the new CA is trusted again. Open Herd (it re-trusts the CA) and run `herd secure myapes-account` to re-issue the site certificate, then restart the browser — it keeps serving the old chain from its cache. The CA lives at `%USERPROFILE%\.config\herd\config\valet\CA\LaravelValetCASelfSigned.crt`.
- **File permission errors** under `storage` or `bootstrap/cache`: close anything that locks the files (an editor search, antivirus or a running dev server; `scripts\preview.ps1 -StopDevServer` stops Vite), then run `php artisan optimize:clear`.
- **Passkeys:** browsers need a secure origin. The profile already serves HTTPS (`herd secure myapes-account`, `APP_URL=https://myapes-account.test`, `SESSION_SECURE_COOKIE=true`); run `herd secure myapes-account` again and restore those two values if the site was ever unsecured.

## Cursor cloud agents

Cursor cloud and Linux agents have no Herd. They use an agent-only path (`bash scripts/local/bootstrap.sh` and `bash scripts/local/dev.sh`, SQLite and `php artisan serve` on `http://127.0.0.1:8000`). It is not a developer setup and is not supported for local development.
