> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Staff, volunteers and students guide

**Audience:** staff, volunteers and students  
**Purpose:** day-to-day work: tickets, cases, pet profiles, consultations and search.

## Workbench (v0.91.0)

Your **Workbench** is the home dashboard after sign-in. It lists tickets, cases, consultations and applications **assigned to you** that you can open. Open it from **My Account → Staff tools → Workbench**, from an organisation **Staff** menu, or via the command palette (same name). Volunteers and students never see delete actions. If nothing is assigned, the empty state says you are all caught up.

## Finding people and the client workspace (v0.78.0 / v0.91.0)

Staff, volunteers and students with `staff.clients.search` can:

- Press **Ctrl K** (⌘K on Mac) and use the **People** group to find Public Accounts and Public Profiles by name, email, username, phone, postcode, date of birth or reference.
- Open **Clients** for a directory with tabs **All**, **With account**, **Profile only** and **Invited**. Each row shows a text badge (**Active account**, **Invited** or **Profile only**). Search, the selected tab and the Account state filter stay in the URL.
- Open a person to the shared workspace tabs: **Overview** (Person 360 with contact consents, documents and linked CRM organisations, plus identity, PIN check, call log, notes, quick actions), **Account Management**, **Account Profile Management**, **Records** and **Activity**. Caller `/staff/callers/{id}` URLs redirect here.
- Date of birth on Account Profile Management is only shown with `staff.clients.sensitive` (administrators).
- Create or link **CRM organisations** (community groups and similar) from Overview or **Staff → Organisations**. This is not the same as Admin → Organisation modules (which only enable service areas).

On **Account Management** for a Profile only person with an email, use **Create MyAPES account** to invite them. For an Invited person, use **Resend sign-in details** if the temporary password expired or was lost (the previous temporary password stops working).

## Profile matching and linking (v0.81.0)

After someone registers, they can confirm they already used APES services by entering date of birth, postcode and first line of address (or skip). Exact matches link automatically; partial matches go to **Clients → Match suggestions**. Staff with `staff.clients.manage` can also **Link profile to account** from Account Management (with a field comparison and reason), and **Unlink** within 30 days. See [[Profile matching and account linking|Profile-matching-and-account-linking]].

## Creating a public client account (v0.79.0)

Staff, volunteers and students with `staff.clients.create` can open **Clients** and use **Add a client** for a local public account:

- Rejects duplicate email or phone, and staff-domain emails (for example `@apes.org.uk`).
- Requires a 4–8 digit phone PIN. It is shown **once** after save — write it down for the caller. It is stored hashed and is never emailed, logged or printed again.
- Email is optional. Tick **Create MyAPES account** (needs an email) to invite them: they receive a welcome email with username and a temporary password that expires in 72 hours and must be changed on first sign-in. Unticked saves a Profile only client who cannot sign in.
- Staff-assisted consent is required; the audit log records who created the account and temporary-password events, without secrets.

Bookings stays under **Tools** for guests and public users only; staff-side roles get a 403 on `/bookings`.

In-app detail: **Staff guide → Clients and the Public Account workspace**.

## Account settings (v0.77.0)

Open **My data** from your avatar for **My data**, **Profile**, **Security**, **My requests**, **Consents**, **Download and erasure** and **Privacy**. See [[Account settings|Account-settings]].

## Push notifications (v0.72.0)

Open **Account → Privacy → Notifications** to turn push on for this browser, choose which types may use push or email, set **quiet hours**, and follow the iPhone **Add to Home Screen** guide when Safari needs it. Staff and volunteers can filter **new ticket** pushes by division.

See [[Push notifications|Push-notifications]] for unblock steps and what appears on the lock screen.

## Live chat

Staff with **Answer live chats** open **Live chat** in the staff menu. The queues are **Waiting**, **Mine** and **All**. Open a chat to reply, add an internal note, assign it to yourself, insert a published knowledge base article, turn it into a ticket, or email the transcript to the visitor. Mark yourself online so waiting-chat alerts reach you. See [[Live chat|Plugin-Live-chat]].

## Managing forms

If you hold **Manage forms**, you can open forms in two places. **Forms** in the staff menu, or **Admin → Forms**, is the full list. On Recruitment or Tickets, **Manage forms** shows only the forms for that plugin. They are the same forms, not a second copy.

Recruitment and Tickets each include a forms extension (a form-set Extension). Use it for that plugin’s forms, such as a volunteer application or a guest ticket form on another APES website. External booking stays on the full Forms list as a link. Public registration is not listed there.

Pause applies to one form. It hides that form and keeps its websites and wording. Turning the plugin off hides every form that belongs to it, and those addresses then show a page not found. That is not the same as pausing a form.

Open a form and choose **Embedding** when that form can appear on another APES website.

The form is ready to embed. List each website under **Allowed websites** (one https address per line, no wildcards). **Save embedding**. **Pause embedding** hides the form everywhere and keeps the websites and the code.

Give the embed code to the person who edits the website. They paste it on the page. Before it goes live, open **Live preview** and check the form together. Nothing typed in that preview is saved or sent. If their page stays blank, add their website address and save again.

You can change the copy’s name, wording, privacy text and the spam checks that are not kept for administrators. Deleting a copy, **Rotate key** and the reCAPTCHA score stay with an administrator.

If you do not see Forms, ask an administrator to grant **Manage forms** on your job role. Detail: [[Embedding forms|Embedding-forms]]. The same steps are in the app under **Staff guide → Managing forms**.
