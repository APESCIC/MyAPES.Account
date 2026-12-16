> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Account settings

**Audience:** everyone signed in (public accounts, staff, volunteers and students)  
**Purpose:** where your data, requests, consents, download and erasure status, security controls and notification choices live. This extends the v0.77.0 account pages.

## Open account settings

1. Open your **avatar** in the top app bar and choose **Account**, or press **Ctrl K** (⌘K on Mac) and choose **Your account**.
2. Use the tabs to move between **My data**, **Profile**, **Security**, **My requests**, **Consents**, **Download and erasure** and **Privacy**.

Old `/profile` links and bookmarks redirect to the matching tab (for example `#passkeys` opens **Security**). `/account/privacy` still opens notifications and cookies.

## Pages

| Tab | Path | What you manage |
| --- | --- | --- |
| **My data** | `/account` | Sign-in email, username (public accounts), sign-in methods summary, **Appearance** (skin, light or dark, calm mode). |
| **Profile** | `/account/profile` | Personal and contact details, photo. Staff on directory sign-in add workplace details colleagues need; directory name and email stay read-only. |
| **Security** | `/account/security` | Password, passkeys, authenticator app, telephone verification PIN, signed-in devices, recent security activity. |
| **My requests** | `/account/requests` | Your tickets and applications, with their state and a link to the record. You only see your own. |
| **Consents** | `/account/consents` | Contact preferences and optional email, with the date they were confirmed, and read-only form consents. |
| **Download and erasure** | `/account/download` | Download a copy of your data, the date of your last download, and the status of an open deletion request. |
| **Privacy** | `/account/privacy` | Push and email notification types, and a cookies summary. |

Push notifications, quiet hours and the iPhone Home Screen guide live under **Privacy → Notifications**. See [[Push notifications|Push-notifications]].

Appearance is also available from the **avatar** menu (Theme at the bottom) without opening **Account** first. See [[User guides|User-guides#appearance]].

## Screenshots and design history

Repository captures under `docs/design-qa/ui-review-profile-*.png` and `save-toast-profile-*.png` show the **previous single profile page**. The live UI uses the pages above. Refresh design captures from `/account`, `/account/profile`, `/account/security`, `/account/requests`, `/account/consents`, `/account/download` and `/account/privacy` when design QA is next updated.

## Related guides

- In-app **Help** → **Account settings** (public guide)
- [[Staff, volunteers and students guide|Guide-Staff-volunteers-and-students]] → Your account
- [Privacy notice](https://myaccount.myapes.me.uk/privacy) for how data is used