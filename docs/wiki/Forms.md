> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Forms

**Audience:** administrators and staff who hold **Manage forms**  
**Purpose:** list, create and update the forms people fill in on MyAPES. Each form has one type: Ticket, Bookings, Recruitment, Custom or System. Public registration stays available at `/register` and is not listed here.

## Where to find Forms

Open **Admin → Forms** (or **Forms** in the staff menu when that is all you can access). Search (Ctrl K) also lists Forms when you have permission.

## A plugin’s forms and the global hub

**Admin → Forms** is the global hub. Use **New form** to create a Ticket, Bookings, Recruitment or Custom form in three steps. The new form opens as a draft. System forms cannot be created from the wizard. Four ready-made forms are marked **Default**: Open a ticket, Book an appointment, Volunteer application and Contact us. You can pause a default form, but you cannot delete it. **Make a copy** creates a draft you can rename.

Type chips filter the list. Search, status and owner stay available. The embedding column shows **Embed code ready**, **Paused**, **Link** or **Not embeddable**. External booking stays a link.

Recruitment and Tickets each have **Manage forms** on the plugin page, and on their form-set Extension. That list shows only that plugin’s forms. They are the same records as the hub, not a second copy. **Open all Forms** returns to the hub.

## Form-set Extensions

Recruitment and Tickets ship a **form-set Extension**. The extension is how the plugin adds its forms to the shared hub.

- **Recruitment** — volunteer forms. Questions stay on the volunteer role. Create, publish and pause the form from the plugin’s forms list or from Admin → Forms.
- **Tickets** — the guest ticket form and embed copies. Both let a guest register while opening a ticket: `/open-a-ticket` creates the Public Account when the form is sent, and embedded forms create or link it after the guest confirms their email. How to place a form on another APES website is in [[Embedding forms|Embedding-forms]].

## Pause and turning a plugin off

**Pause** is per form. **Pause this form** or **Pause embedding** hides that form and keeps its websites, wording and embed code.

Turning the host plugin off everywhere hides its forms. They leave the hub, and their public and embed addresses return **not found** (404). That is not a pause, and it does not delete the records. Turn the plugin back on to show the forms again.

These pages never include embed secrets. **Rotate key** is an administrator action on the Embedding tab. Copy the new code from the screen. Do not copy a key into a guide.

## Who can do what

| Role | Access |
| --- | --- |
| Administrator | Full Admin area including Forms |
| **Manage forms** holder | Admin → Forms only: copies, status, wording, privacy, embedding and allowed websites |
| Other staff | No Forms link; ask an administrator |
| Public | Fills forms in the normal way; no Admin access |

Administrators grant **Manage forms** under **Admin → Security → Access** (job roles). Every grant or removal is recorded in the audit log.

## What you can change on a form

- **Overview** — status, public link, copy or pause embed ticket forms.
- **Fields** — read-only catalogue of fields, except Custom forms, where you add, edit, reorder and remove fields and see a live preview. Recruitment questions are edited on each vacancy.
- **Spam protection** — honeypot and minimum fill time; administrators also set reCAPTCHA score thresholds.
- **Privacy** — consent wording, privacy notice link and policy version.
- **Embedding** — where the form may appear, the embed code, the theme and a live preview. See [[Embedding forms|Embedding-forms]].
- **Submissions** — shortcut to the submissions list where the app tracks them. Embedded tickets can be filtered by website.
- **History** — last 50 changes with who made them.

Administrators only: delete an embed copy, rotate the embed key and open Integrations.

## Related

- [[Admins guide|Guide-Admins]] — granting **Manage forms**
- [[Embedding forms|Embedding-forms]]
- [[Roles and access|Roles-and-access]]
- [[Tickets|Plugin-Tickets]] — guest open-a-ticket from an embed