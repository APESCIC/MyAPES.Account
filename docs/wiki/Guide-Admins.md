> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Admins guide

**Audience:** admins  
**Purpose:** Admin menu sections — People, Security, Modules, Communication and System.

## Menu sections (v0.89.0)

- **Control centre** — account, service and plugin numbers, plus health for mail, sign-in and packages (same `/admin` URL as the former Overview).
- **People** — Public Accounts, Public Profiles (profile-only), Staff Accounts. Access moved out of People into Security. Public Profiles include **Match suggestions** for partial registration matches, plus link/unlink on the hub (v0.81.0). See [[Profile matching and account linking|Profile-matching-and-account-linking]].
- **Security** — Overview (2FA / passkey / suspension counts and recent events), Audit log (filter and export), Access (groups, roles, permissions), Keys and secrets, Sign-in policy. Links to API clients and Webhooks (those pages stay under Settings).
- **Modules** — Modules, Plugins, Catalogue (Core, Modules, Plugins, Extensions, Add-ons), Versions. An **Add-on** is an installable integration, not a Plugin. Extensions hosted by a plugin (for example Recruitment forms) ship from v0.90.0.
- **Communication** — Email Templates, Email import.
- **Forms** — every in-app and embed form in one list ([[Forms]]).
- **System** — Settings (General, Integrations, Push, API clients, Webhooks, API docs — no Keys tab), Maintenance.
- **Support** — Admin guide in Help.

Related: [mail.md](https://github.com/APESCIC/MyAPES.Account/blob/main/docs/mail.md), [[Security]], [[General settings|General-settings]].

## Forms and Manage forms

**Admin → Forms** is the global hub. It lists registration, open-a-ticket, recruitment applications, embed copies and external booking links. Public registration (Core) and external booking are not plugin extensions.

Recruitment and Tickets each ship a **form-set Extension**. Open the plugin and choose **Manage forms** (or open the extension on that plugin) to see only that plugin’s forms. They are the same records as the hub. **Open all Forms** returns to the hub.

**Pause** is per form. **Pause this form** or **Pause embedding** hides that one form and keeps its settings. Turning the host plugin off everywhere hides its forms. Their public and embed addresses then return not found (404). That is not a pause, and it does not delete the records.

Staff who only need to maintain forms can hold **Manage forms** (`forms.manage`) without wider Admin access: they see **Forms** in the staff menu and Admin shows only that section.

Grant **Manage forms** on a job role under **Admin → Security → Access**, then assign the role to staff who need it. See [[Forms]] for what holders can change. Guides never include embed secrets. **Rotate key** stays on the Embedding tab for administrators.

## Embedding a form

Open the form and choose the **Embedding** tab. Full steps, including what a website editor does: [[Embedding forms|Embedding-forms]].

- Embeddable forms are ready to embed. There is no **Make embeddable** switch.
- **Allowed websites** is one https address per line, with no wildcards or paths, up to 20. Save with **Save embedding**. The form loads only on those websites.
- **Pause embedding** hides the form on every website and keeps the list and the code.
- **Embed code** has a script snippet and an iframe fallback, each with a copy button.
- **Theme inside the embed** is Glassy, in light, dark, or match the visitor’s device. The preview updates before you save.
- **Live preview** offers **Desktop**, **Mobile** and **Open sample page**. Nothing typed there is saved or sent.
- **Rotate key** is for administrators only. The old code stops working, so every website must paste the new code.

## Live chat

**Admin → Live chat** turns the widget on or off, sets messages, opening hours (Europe/London), visitor name and email, allowed websites, transcript retention (12 months by default) and saved replies. Paste the widget script on each allowed website. Staff with **Answer live chats** open **Live chat** in the staff menu. See [[Live chat|Plugin-Live-chat]].

## Settings and related pages

Admin → Settings (v0.62.0): [[Integrations]] (TinyMCE and Google reCAPTCHA keys), [[API clients|API-clients]] (tokens for APES apps) and [[Webhooks]] (signed change events for APES apps).

Admin → Settings → General (v0.64.0) is the first tab and the one Settings opens on: the support contact, whether people can register for a public account, the site banner on public pages, and read-only retention and upload limits. Saving writes an `admin.settings.general_saved` audit event naming the changed settings only. See [[General settings|General-settings]].

Admin → Communication → Email import (v0.63.0): the reply mailbox connection, its step-by-step test, import status, readiness checklist and connection log. See [[Replies by email|Replies-by-email]].

Admin → Settings → Push notifications (v0.72.0): VAPID keys (generate, paste or clear), pause all web push, anonymous stats and send test to your own subscribed devices. Keys saved under **Admin → Security → Keys and secrets** beat server `.env`; rotating keys clears every subscription. See [[Push notifications|Push-notifications]] and the deploy section in [[Release and Cloudron deploy|Dev-Release-and-Cloudron-deploy]].
