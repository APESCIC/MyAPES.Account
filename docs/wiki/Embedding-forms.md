> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Embedding forms

**Audience:** administrators, staff who hold **Manage forms**, and people who edit APES websites  
**Purpose:** put a guest open-a-ticket form on another APES website, and check it before it goes live.

The form is separate from **Open a ticket** on MyAPES Account. People do not sign in on this site. They agree to the privacy notice before they can send the form, then confirm their email. Staff are told only after that, and the ticket shows which website it came from.

## Where to find it

Open **Admin → Forms** (or **Forms** in the staff menu when that is all you can open). Choose the form, then the **Embedding** tab.

| Who | What they can do |
| --- | --- |
| Administrator | Everything on the tab, including **Rotate key** |
| **Manage forms** holder | Make embeddable, allowed websites, pause, embed code, theme and live preview |
| Other staff | No Forms link. Ask an administrator |
| Website editor | Pastes the code. Asks a Manage forms holder to add the website and to check the preview |

Codes from v0.69.0 still open on `/embed/tickets/…`. New code uses `/embed/forms/loader.js`. Logged-in ticket screens are never embedded.

## On the Embedding tab

The labels below are the ones on the screen.

- **Make embeddable** — when this is on, the allowed websites can show the form. Turning it off hides the form and keeps your websites and wording.
- **Allowed websites** — one exact https address per line, such as `https://www.apes.org.uk`. No wildcards or paths. Up to 20. An http address is only allowed on the local Herd site, for example `http://myapes-account.test`.
- **Save embedding** — stores the switch and the website list.
- **Pause embedding** / **Resume embedding** — pausing keeps the websites and the embed code, and hides the form on every website.
- **Embed code** — **Script snippet** (resizes the form) and **Iframe fallback** (when the website cannot run the script). **Copy script** and **Copy iframe** copy that code and say **Copied**.
- **Rotate key** — administrators only. Rotating the key stops the old embed code from working. Every website must paste the new code.
- **Theme inside the embed** — Glassy, in **Light**, **Dark**, or **Match device**. The preview updates before you save.
- **Live preview** — a sample website with the form inside. **Desktop**, **Mobile** and **Open sample page**. Nothing typed here is saved, and nothing is sent.

**Submissions** on the same form can be filtered by **Website**.

## Pause and a plugin that is turned off

**Pause embedding** hides one form on every website and keeps the websites and the code. Turning the Tickets or Recruitment plugin off everywhere is different: that plugin’s forms leave the list, and their public and embed addresses show as not found. Ask an administrator if a form disappears from Admin → Forms entirely.

These pages never include embed secrets. **Rotate key** is for administrators, on the Embedding tab. Copy the new code from the screen.

## For website editors

1. Paste the code onto the page where the form should appear. Use the script when the site can run it, or the iframe when it cannot.
2. Check the preview before you publish. Ask the person who looks after forms to open **Admin → Forms**, choose the form, open **Embedding**, and use **Live preview**. Nothing typed in the preview is saved or sent.
3. If the form does not appear, ask someone with **Manage forms** to add your website under **Allowed websites** and to turn on **Make embeddable**.

## Related

- [[Forms]] — the Forms hub and who can change what
- [[Admins guide|Guide-Admins]] — granting **Manage forms**
- [[Staff, volunteers and students|Guide-Staff-volunteers-and-students]] — Managing forms in plain words
- [[Tickets|Plugin-Tickets]] — how a guest ticket is created
- In the app: Help → **Embed a ticket form** (`/help#embed-ticket`)
