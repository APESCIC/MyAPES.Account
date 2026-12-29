> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Plugin: Tickets

**Audience:** everyone  
**Purpose:** what the Tickets plugin does and who can do what.

## Open a ticket (public)

From v0.82.0, `/open-a-ticket` is a **guest form** that can also create a Public Account:

1. Guests fill in their profile details (name, date of birth, address, mobile, email), pick a service and area, and submit with consent. They can use **Already have an account? Sign in** at the top; entered fields are kept in the session and restored after sign-in.
2. A new email creates an invited Public Account, a profile, and an open ticket in one step. Sign-in details and the ticket reference are emailed (temporary password, forced change on first sign-in).
3. If the email already belongs to a Public Account, the on-screen message is the same (“Check your email”). A **draft** ticket is held for 7 days until the holder signs in and confirms it; staff can filter drafts in each service’s ticket list.
4. Profile matching (v0.81.0) runs on new accounts: a full date of birth + postcode + address line 1 match links automatically; partial matches go to the staff review queue without telling the guest.
5. Signed-in public users see the form with their details filled and no sign-up section. Staff Accounts cannot complete the public form.
6. When **Admin → Settings → General** has registration closed, the guest form falls back to sign-in only.
7. Invited accounts that never sign in are flagged after 30 days on **Admin → People → Public Accounts** (status filter **Unclaimed invited**). Their tickets are kept.

## Staff guide: drafts and matching review

- **Draft tickets** (status `draft`) appear when someone used an existing account’s email. They expire after 7 days if not confirmed. Confirmations are emailed to the account holder.
- **Profile match suggestions** from guest submissions use the same staff/admin review queues as registration matching (see the Profile matching wiki page).

## Embed a guest open-a-ticket form

Tickets ships a **form-set Extension**. **Manage forms** on the Tickets plugin lists that plugin’s forms. **Admin → Forms** is the same records, plus forms that are not part of a plugin. External booking stays a link. Public registration is not listed. **Open all Forms** returns to the hub.

Other APES websites can show a **guest** ticket form (no MyAPES sign-in). **Open a ticket** and its copies each have their own embed code on the **Embedding** tab. See [[Embedding forms|Embedding-forms]].

**Pause embedding** hides that one form and keeps the websites and the code. Turning Tickets off everywhere hides its forms, and their public and embed addresses return not found (404). That is not a pause. These pages never include embed secrets.

1. List each **Allowed website** (one https address per line). On the local Herd site you can also use `http://myapes-account.test`.
2. Copy the **Script snippet** or the **Iframe fallback** and paste it on an allowed page. Check **Live preview** first. Nothing typed in the preview is saved.
3. Guests submit their details with consent. They confirm their email before staff are notified. The ticket records the website it came from.
   - From v0.94.0, confirming the email also registers the guest. A new email gets an invited Public Account and profile linked to the ticket, and receives sign-in details with a temporary password. Nothing is created until the email is confirmed.
   - An email that already has a Public Account is linked to that account, so no duplicate is created. Profile matching runs for new accounts as it does on `/open-a-ticket`.
   - Staff see whether the account is **Invited** and whether the email is confirmed at the top of the ticket. Account creation and ticket linking are recorded in the audit log.
   - When registration is closed in **Admin → Settings → General**, embedded forms keep taking tickets without creating accounts. Existing accounts are still linked.
4. Logged-in ticket screens are never embedded. Staff cannot use the guest embed as themselves.

Codes issued in v0.69.0 still load on `/embed/tickets/…`. New snippets use `/embed/forms/loader.js`.

## Replying by email

Ticket owners and staff can reply to a ticket update email instead of logging in. The reply is posted as a public message marked **by email**; internal notes cannot be sent by email, and replies to closed tickets are not added. See [[Replies by email|Replies-by-email]].

Code: [`plugins/`](https://github.com/APESCIC/MyAPES.Account/blob/main/plugins)
