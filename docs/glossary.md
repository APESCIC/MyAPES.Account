# Product terminology glossary

Single source for **UI wording** in MyAPES Account. Architecture layer names stay in [architecture.md](architecture.md), [ADR 0001](adr/0001-core-modules-plugins.md) and [ADR 0002](adr/0002-extensions-and-addons.md); keep the same words in both places.

Locale and key conventions: [localisation.md](localisation.md). Canonical labels live in `lang/en_GB/terms.php`. Deprecated synonyms for CI lint ([#276](https://github.com/APESCIC/MyAPES-Account/issues/276)) live in `config/glossary.php`.

**Rules**

- Display labels only — do not rename stored permission strings or live URLs for wording.
- Use `__('terms.*')` / `trans_choice('terms.*', $n)` for product terms, and `App\Support\WorkflowLabels` for stored workflow values ([Workflow labels](#workflow-labels)).
- Bambie’s approval of the Language milestone plan is glossary sign-off for Wave 0b.

## Product and layers

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| MyAPES Account | This application — the one product name (chrome, emails, page titles, public notices, docs). Every page title ends “\| MyAPES Account”. | Brand, titles, emails, footer, docs. | MyAPES Core (retired in 0.45.0; historic release notes only); “the Core app” as a display name. | `terms.app_name` |
| Core | Always-on platform layer (auth, accounts, profiles, access, Admin shell, …). | Rarely as a standalone nav label; say Admin, Access, etc. for screens. | Calling an organisation area or plugin “Core”. | `terms.core` |
| Module | Organisation area package (`modules/<slug>`). | Admin → **Modules** (enable areas). Area hubs use the area’s public name. | sub-core; service area / Service (when it means the area); calling a feature a module in UI. | `terms.module` / `terms.modules` |
| Plugin | Reusable feature package (`plugins/<slug>`), enabled per module. | Admin → **Plugins**; empty states (“Plugins will appear here…”). | module / module type (when it means a feature); using “add-on” to mean a Plugin. | `terms.plugin` / `terms.plugins` |
| Extension | Feature hosted by exactly one plugin (`App\Core\PluginExtensions`). | Admin → **Catalogue** → Extensions; plugin detail. | Calling a Plugin or Add-on an Extension. | `terms.extension` / `terms.extensions` |
| Add-on | Installable integration (settings and health; `App\Core\Addons`). | Admin → **Catalogue** → Add-ons; Integrations settings stay for keys. | Using “add-on” as the primary label for a Plugin. | `terms.addon` / `terms.addons` |
| Plugin enablement | One module with one plugin switched on (e.g. `apes-cic:recruitment`). | Settings and enablement copy: “enabled for this module”. | module instance (in UI). | `terms.plugin_enablement` |
| Plugin settings | Per-enablement settings edited from Admin → Plugins. | **Settings** link / **Plugin settings** page titles. | module settings (in UI). | `terms.plugin_settings` |
| Control centre | Admin overview for health and essential options. | Admin home (`/admin`) title and chrome. | A second admin home URL. | `terms.control_centre` |
| Catalogue | Five-tab list of Core, Modules, Plugins, Extensions and Add-ons. | Admin → **Catalogue**. | Replacing Admin → Modules or Admin → Plugins. | `terms.catalogue` |
| Admin | Unified staff administration shell after v0.35. | Primary nav **Admin**; page titles under `/admin`. | Super Admin as a nav door or page-family label. | `terms.admin` |

## Account types

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| Public Account | Local public account (service user). | Admin → **Public Accounts**; filters `account_type=public`. | Public user(s); service-user; citizen; customer. | `terms.public_account` / `terms.public_accounts` |
| Staff Account | Directory-backed staff, volunteer, or student account. | Admin → **Staff Accounts**; staff sign-in copy. | Staff user(s); employee-only wording that excludes volunteers/students when the screen covers all staff accounts. | `terms.staff_account` / `terms.staff_accounts` |
| Public Profile | The public-facing profile record belonging to a Public Account. | Profile chrome for Public Accounts. | Bare **Profiles** or **Accounts** when the screen means Public Profiles. | `terms.public_profile` / `terms.public_profiles` |
| Client | Umbrella for Public Accounts and Public Profiles (decided 17 Nov 2026). | Callers matching, casework and phone-desk copy when the person may be an account or a profile. | Using Client for Staff Accounts. | `terms.client` / `terms.clients` |
| Caller | A client on the phone (not a separate account type). | Callers screens and matching copy. | Treating Caller as a third account type. | `terms.caller` / `terms.callers` |
| Staff | Short label for Staff Accounts in tight chrome. | Staff sign-in and some badges. | Staff user(s) as the main label. | `terms.staff` |

## Access (RBAC) vs Recruitment

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| Job role | Access capability pack under Admin → Access (not a vacancy). | Access → **Job roles**. | Roles (alone) on Access screens when it could mean Recruitment; Recruitment role. | `terms.job_role` / `terms.job_roles` |
| Human Resources | Seeded job role (`human-resources`) that grants Recruitment manage (Roles and Applications) on top of staff. Not a vacancy and not a protected role. | Access → **Job roles**; Recruitment access matrix. | HR as a protected tier; Recruitment role. | — (job role title) |
| Access group | Managed Cloudron / directory group for authorisation. | Access → **Groups**. | Calling groups “roles”. | `terms.access_group` / `terms.access_groups` |
| Permission | Catalogue ability string (stored keys unchanged). | Access → **Permission catalogue**; display labels only. | Renaming stored keys for wording. | `terms.permission` / `terms.permissions` |
| Spatie Role | Framework role model used for Access tiers — not a vacancy. | Rarely named in UI; prefer Job role / protected role. | Role on public Recruitment pages. | — (code only) |
| Recruitment role | Vacancy / opening; model `RecruitmentRole`. | Public: **Open roles**; manage: **Roles** in the Recruitment submenu. | Job role; Spatie Role; Access “Roles”. | `terms.recruitment_role` / `terms.recruitment_roles` |
| Open roles | Public board of open vacancies. | Public Recruitment submenu and board title. | Jobs board; Careers (as the product label). | `terms.open_roles` |
| My applications | Signed-in public user’s own applications. | Public Recruitment submenu. | My roles; Applications (alone when ambiguous with staff review). | `terms.my_applications` |
| Recruitment | Plugin and the single Recruitment primary (0.41.3). The page submenu shows Open roles, My applications, Roles and Applications as each account is allowed. | Primary **Recruitment** for guests and signed-in accounts; Admin Plugins name. | Recruit manage (retired second primary); Roles as the primary label. | `terms.recruitment` |

## Organisation areas (modules)

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| APES CIC | Module `apes-cic` (prefix `/apes-cic`). | Hubs, staff chrome, enablement lists. | CIC alone when ambiguous; renaming the live prefix. | `terms.apes_cic` |
| Pet Care Clinic | Module `pet-care-clinic` (prefix `/petcare`). Full public name: APES Pet Care Clinic. | Hubs and enablement; short **Pet Care Clinic** is fine in tight chrome. | Petcare as one word in prose; renaming `/petcare`. | `terms.pet_care_clinic` |
| Shelter and Rescue | Module `shelter-rescue` (prefix `/shelter`). Full public name: APES Shelter and Rescue. | Hubs and enablement; short **Shelter** only when context is clear. | Shelter Rescue without “and”; renaming `/shelter`. | `terms.shelter_and_rescue` |

## Plugins (feature names)

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| Tickets | Helpdesk / support tickets plugin. | Plugins index, hubs, nav. | Helpdesk as the product name (synonym for search only). | `terms.tickets` |
| Cases | Casework plugin. | Plugins index, hubs, nav. | Tickets (when it means cases). | `terms.cases` |
| Recruitment | Openings / applications plugin (see above). | Plugins index; public Recruitment. | Jobs as the product name. | `terms.recruitment` |
| Consultations | Clinic consultations plugin. | Plugins index, Pet Care hubs. | Appointments as the product name. | `terms.consultations` |
| Pet Profiles | Shared pet record plugin (URL segment `/pets`). | Plugins index, hubs; **Pets** in some list chrome is OK when space is tight. | Animals as the product name; renaming `/pets`. | `terms.pet_profiles` |

## Shared screens and statuses

| Canonical | Meaning / audience | Use in UI | Avoid | Lang key |
| --- | --- | --- | --- | --- |
| Dashboard | Signed-in home. | Nav **Dashboard**; title Dashboard. | Home (when the screen is the signed-in dashboard). | `terms.dashboard` |
| Profile | Personal and contact details tab under Account settings. | Tab **Profile** (`/account/profile`); nav label **Account**. | A single combined profile/settings page (removed in v0.77.0). | `terms.profile` |
| Submitted | Application received, awaiting review. | Application status badges and filters. | Pending (unless a distinct status exists). | `terms.status.submitted` |
| Shortlisted | Application shortlisted by staff. | Status badges. | Under Review (that is a separate, earlier status). | `terms.status.shortlisted` |
| Accepted | Application accepted. | Status badges. | Approved (prefer Accepted for recruitment applications). | `terms.status.accepted` |
| Rejected | Application rejected. | Status badges. | Declined (prefer Rejected for recruitment applications). | `terms.status.rejected` |
| Draft | Recruitment role not yet published. | Staff role status. | Unpublished (as the primary status word). | `terms.status.draft` |
| Open | Recruitment role accepting applications. | Staff/public role status. | Live / Active (as the primary status word). | `terms.status.open` |
| Closed | Recruitment role no longer accepting applications; ticket, case, consultation or application finished. | Status badges, filters and selects. | Archived (unless a distinct archive state exists). | `terms.status.closed` |
| Under Review | Application being reviewed by staff. | Application status badges and filters. | In review (that is the Shelter case status). | `terms.status.under_review` |
| Withdrawn | Application withdrawn by the applicant. | Application status badges. | Cancelled. | `terms.status.withdrawn` |
| In Progress | Ticket, APES CIC case or consultation being worked on. | Status badges and selects. | Pending; Active. | `terms.status.in_progress` |
| In Review | Shelter case being reviewed. | Shelter case status. | Under Review (that is the application status). | `terms.status.in_review` |
| Waiting on User | APES CIC case waiting for the service user to reply. | Case status. | On hold; Pending. | `terms.status.waiting_on_user` |
| Resolved | Ticket or APES CIC case resolved, before closing. | Status badges and selects. | Fixed; Done. | `terms.status.resolved` |

## Workflow labels

Stored values stay snake_case (`in_progress`, `not_neutered`). Screens show the Title Case label from `lang/en_GB/terms.php`, never the raw value. Short words such as *on* stay lower case (**Waiting on User**).

| Group | Stored values | Labels | Lang keys |
| --- | --- | --- | --- |
| Priority (tickets, APES CIC cases) | `low`, `medium`, `high`, `urgent` | Low, Medium, High, Urgent | `terms.priority.*` |
| Shelter case type | `adoption`, `surrender`, `rescue`, `fostering` | Adoption, Surrender, Rescue, Fostering | `terms.case_type.*` |
| Recruitment role category | `staff`, `volunteer`, `student` | Staff, Volunteer, Student | `terms.recruitment_category.*` |
| Pet sex | `male`, `female`, `unknown` | Male, Female, Unknown | `terms.sex.*` |
| Pet neutering status | `neutered`, `not_neutered`, `unknown` | Neutered, Not Neutered, Unknown | `terms.neutering_status.*` |
| Ticket area (Shelter, Pet Care) | `adoption`, `surrender`, `rescue`, `fostering`, `animal_welfare`, `appointment`, `consultation`, `prescription`, `billing`, `follow_up`, `other` | Adoption, Surrender, Rescue, Fostering, Animal Welfare, Appointment, Consultation, Prescription, Billing, Follow Up, Other | `terms.ticket_area.*` |

## en_GB spelling

Use UK English in user-facing copy:

| Prefer | Avoid (US / mixed) |
| --- | --- |
| organisation | organization |
| authorise / authorised | authorize / authorized |
| licence (noun) / license (verb) | license for both |
| programme (scheme of work) | program (except computer program) |
| enquiry | inquiry (except formal legal Inquiry) |
| centre | center |
| colour | color |
| behaviour | behavior |

Framework messages in `lang/en_GB/` already follow this (see Wave 0 / #265).

## Machine-readable deprecated synonyms

`config/glossary.php` → `deprecated_synonyms` lists patterns CI ([#276](https://github.com/APESCIC/MyAPES-Account/issues/276)) may grep in Blade and lang values. Each entry has `canonical`, optional `contexts` (`nav`, `public_ui`, `admin_ui`), and `notes`. Do not treat permission strings or live URLs as violations.
