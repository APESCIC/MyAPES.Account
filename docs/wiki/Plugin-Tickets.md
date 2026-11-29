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

## Embed a guest open-a-ticket form (v0.69.0)

Other APES websites can embed a **guest** ticket form (no MyAPES sign-in). This is separate from `/open-a-ticket`:

1. In **Admin → Embed forms**, create a form, pick enabled services, and list allowed parent origins (HTTPS hosts). Include Herd hosts such as `https://myapes-account.test` when testing locally.
2. Copy the embed snippet (loader script + `data-public-key`). Paste it on an allowed parent page.
3. Guests submit name, email, service, area, subject and details with GDPR consent. They confirm their email before staff are notified. If the email matches an existing public account, that user owns the ticket after verify.
4. Logged-in ticket screens are never embedded. Staff cannot use the guest embed as themselves.

## Replying by email

Ticket owners and staff can reply to a ticket update email instead of logging in. The reply is posted as a public message marked **by email**; internal notes cannot be sent by email, and replies to closed tickets are not added. See [[Replies by email|Replies-by-email]].

Code: [`plugins/`](https://github.com/APESCIC/MyAPES.Account/blob/main/plugins)
