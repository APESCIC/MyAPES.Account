> This page is synced from `docs/wiki` in the repository. Edits made here are overwritten on the next sync; suggest changes through a pull request or in [Discussions (Docs and guides)](https://github.com/APESCIC/MyAPES.Account/discussions/categories/docs-and-guides).

# Glossary

**Audience:** everyone  
**Purpose:** terms used in the app and code, including Core versus Account naming.

The full glossary lives in the repository so it changes with the code: [docs/glossary.md](https://github.com/APESCIC/MyAPES.Account/blob/main/docs/glossary.md).

Short version:
- **MyAPES Account**: the product name people see.
- **Public Account** / **Staff Account**: the two account types (not “Public user” / “Staff user”).
- **Public Profile**: a Public Account’s profile record.
- **Client**: umbrella for Public Accounts and Public Profiles; **Caller** is a client on the phone.
- **Core**: the shared base of the app (sign-in, people, settings).
- **Module**: an organisation area: APES CIC, Pet Care Clinic, Shelter and Rescue.
- **Plugin**: a reusable feature used by modules: tickets, pet profiles, cases, recruitment, consultations.
- **Extension**: a feature hosted by one plugin. A **form-set Extension** (Recruitment and Tickets forms, from v0.90.0) adds that plugin’s forms to **Admin → Forms**. **Manage forms** on the plugin shows the same records. Pause is per form. Turning the host plugin off hides those forms (not found). Guides never include embed secrets.
- **Add-on**: an installable integration (for example TinyMCE or reCAPTCHA). Not a Plugin.
- **Control centre**: the Admin overview at `/admin`.
- **Catalogue**: the five-tab Admin list of Core, Modules, Plugins, Extensions and Add-ons.
