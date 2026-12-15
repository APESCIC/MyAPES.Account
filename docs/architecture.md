# Architecture

MyAPES Account is five layers: **Core > Modules > Plugins > Extensions > Add-ons**.

The three foundation layers are in [ADR 0001](adr/0001-core-modules-plugins.md). Extensions and Add-ons are in [ADR 0002](adr/0002-extensions-and-addons.md). This page is the map later work builds against. The file-by-file inventory is [architecture-inventory.md](architecture-inventory.md) ([#280](https://github.com/APESCIC/MyAPES-Account/issues/280)).

Routes, permissions, migrations, and URLs stay as they are until a later child says otherwise. Add-on settings keep today’s `integration_{key}` groups.

## Layers

### Core

Always on. Core has no knowledge of a specific organisation area or feature.

- Sign-in and auth: local public accounts, and staff sign-in through Cloudron OIDC
- Accounts and profiles
- Access: directory groups, job roles, and permissions
- Notifications (the delivery mechanism, not a feature's message copy). Mail templates, branding, the outbound log and Admin Emails: [mail.md](mail.md)
- Settings: the shared store `App\Core\Settings\AppSettings` (table `app_settings`; a non-empty `.env` value wins). General options (support contact, public registration, site banner) are the `general` group, read through `App\Core\Settings\GeneralSettings` and edited on Admin → Settings → General ([wiki](wiki/General-settings.md))
- Unified Admin shell, including maintenance
- Audit, health, and the change log (public `/change-log` hub; no Admin release editor)
- Shared attachments

Core depends only on the framework and vendor packages. It exposes contracts that modules and plugins implement: registry, navigation, dashboard providers, settings, permissions, and the current module context.

### Modules

Organisation areas. Each has its own navigation, route prefix, hub, and staff, and it chooses which plugins it enables.

| Module | Slug | Live prefix |
| --- | --- | --- |
| APES CIC | `apes-cic` | `/apes-cic` |
| APES Pet Care Clinic | `pet-care-clinic` | `/petcare` |
| APES Shelter and Rescue | `shelter-rescue` | `/shelter` |

The live prefix is not the slug. Bookmarks keep the prefix. See [URLs](#urls).

### Plugins

Reusable features. A module enables a plugin; the plugin does not belong to one module.

| Plugin | Slug | Shared? |
| --- | --- | --- |
| Tickets | `tickets` | All three modules. One controller and one view set today. |
| Cases | `cases` | APES CIC and Shelter and Rescue. One `ShelterCase` model, distinguished by the area slug. |
| Recruitment | `recruitment` | APES CIC only. Public board at `/recruitment`. Vacancy model is `RecruitmentRole` (never Spatie `Role`, never an Access job role). |
| Consultations | `consultations` | Pet Care Clinic only. Depends on Pet Profiles. |
| Pet Profiles | `pet-profiles` | Pet Care Clinic and Shelter and Rescue. URL segment is `/pets`. |

### Extensions

Features hosted by exactly one plugin. Contracts and the registry live in `App\Core\PluginExtensions` (not `App\Core\Extensions`, which is the module/plugin platform package machinery). Host code lives under the host plugin, for example `Plugins\Recruitment\PluginExtensions\…`. An extension must not import a second plugin or a module. When the host plugin is disabled everywhere, its extensions are hidden.

A **form-set** Extension (`PluginExtensionDefinition::KIND_FORM_SET`) contributes `FormDefinition`s via `FormRegistry` (for example `recruitment.forms` and `tickets.forms`, shipped in v0.90.0). When the host plugin is disabled everywhere, those forms are omitted from `FormRegistry` and their public/embed URLs return **404** (not paused). Pause remains a per-form status on an otherwise enabled host. Other Extensions use kind `feature` (the default).

### Add-ons

Installable integrations (settings, health tester, enablement). Contracts and the registry live in `App\Core\Addons`. Today’s Integrations (`IntegrationRegistry`, TinyMCE, reCAPTCHA) are the first Add-ons. Stored settings keys and Admin Integrations URLs stay. Add-ons are not Plugins.

## Dependency rules

[#294](https://github.com/APESCIC/MyAPES-Account/issues/294) enforces these in CI via `tests/Architecture/StructureArchitectureHardFailTest` (hard-fail). Fixture proofs live in `StructureArchitectureRuleFixturesTest`. Scanner: `App\Support\ArchitectureDependencyScanner` (hand-rolled PHPUnit — no Pest/`phpat`).

1. Core does not `use` a Module or Plugin namespace. (String FQCNs in the morph map are allowed.)
2. A module depends on Core and on the plugins it enables, only through those plugins' public contracts and manifests.
3. A plugin depends on Core contracts, plus plugins named in its manifest `PluginDependency` list. It does not import a module. Cross-plugin imports are limited to `Contracts\`, `Models\`, and `Support\`.
4. A module does not import another module.
5. A plugin receives the current module as context (slug, route prefix, settings). It does not hard-code a module slug to reach that module's internals.
6. Legacy feature controller folders (`app/Http/Controllers/{ApesCic,Shelter,PetCare}`) and `app/Modules/{Activity,Analytics,Attention,Detectors,Summaries}` stay empty of PHP.
7. An Extension depends on Core and its host plugin only. It must not import a second plugin or a module ([ADR 0002](adr/0002-extensions-and-addons.md)).
8. An Add-on depends on Core only. It must not import a Module, Plugin, or Extension namespace.

See [docs/developer-guide.md](developer-guide.md) for `make:module` / `make:plugin`.

## How a request flows

Today, `routes/web.php` copies `subCoreKey` and `moduleKey` onto each route, and middleware `service.selected:{subCore}` / `module.available:{subCore},{module}` gates them.

Target flow, once [#283](https://github.com/APESCIC/MyAPES-Account/issues/283) and [#287](https://github.com/APESCIC/MyAPES-Account/issues/287) land:

1. Core middleware: auth, account ready, maintenance, directory revalidation.
2. Module route group: the live prefix, and a `ModuleContext` for that module.
3. Plugin controller: the plugin's action, reading `ModuleContext` instead of a hard-coded area.

Public Recruitment is the exception that has no module prefix. It is still the Recruitment plugin, with APES CIC as the enabling module, gated by `module.available:apes-cic,recruitment`.

## Vocabulary

UI wording lives in [glossary.md](glossary.md) and `lang/en_GB/terms.php` ([#267](https://github.com/APESCIC/MyAPES-Account/issues/267)). Hard-coded string checklist: [i18n-inventory.md](i18n-inventory.md) ([#266](https://github.com/APESCIC/MyAPES-Account/issues/266)). This page is the source for **layer names**. Use the same words in both. Locale and key conventions: [localisation.md](localisation.md). Deprecated synonyms for CI: `config/glossary.php`.

| Canonical term | Meaning | Deprecated synonyms |
| --- | --- | --- |
| Core | The platform layer above | — |
| Module | An organisation area | sub-core, service area, Service (when it means the area) |
| Plugin | A reusable feature | module, module type (when it means a feature); “add-on” when it means a Plugin |
| Extension | Feature hosted by one plugin | Calling a Plugin or Add-on an Extension |
| Add-on | Installable integration | Using “add-on” as the primary label for a Plugin |
| Plugin enablement | One module with one plugin switched on | module instance |
| Plugin settings | Per-enablement settings edited from Admin → Plugins | module settings |
| Control centre | Admin overview at `/admin` | A second admin home |
| Catalogue | Five-tab package list (Core … Add-ons) | Replacing Modules or Plugins indexes |

Do not call an Access job role, or Spatie's `Role`, a recruitment role. Do not call a recruitment vacancy a job role. `RecruitmentRole` is the vacancy.

The Admin Plugins index already says Plugins; the code underneath may still say module. Live URLs and stored permission strings stay until an explicit rename child.

## Rename map

| In the code today | Means | Target name |
| --- | --- | --- |
| `SubCoreDefinition`, `sub_core_key`, `service.selected` | Organisation area | Module, module slug |
| `ModuleDefinition`, `module_key`, `module.available` | Feature | Plugin, plugin slug |
| `ModuleInstanceDefinition` (`apes-cic:tickets`) | Area × feature | Plugin enablement |
| `module_installations`, `module_settings` | Rows for that pair | Same tables until a child renames them |
| `FirstPartyModuleRegistry` | Hard-coded matrix | Module registry + plugin manifests |
| `/admin/modules` | Plugins screen | Keep the URL ([URLs](#urls)) |

## Folder layout (proposal for #281)

Approved by [ADR 0001](adr/0001-core-modules-plugins.md). Skeletons landed in #281; Wave 1 (#282–#283/#287) filled Core contracts and moved Core accounts/auth into `app/Core`.

```
app/Core/...                         App\Core\
modules/<slug>/src/...               Modules\<Studly>\
modules/<slug>/{routes,resources/views,lang,config,database/migrations,tests}
plugins/<slug>/src/...               Plugins\<Studly>\
plugins/<slug>/{routes,resources/views,lang,config,database/migrations,database/factories,tests}
```

Examples: `modules/apes-cic` → `Modules\ApesCic`, `plugins/pet-profiles` → `Plugins\PetProfiles`. One service provider per module and per plugin, discovered from the registries. Core providers stay in `bootstrap/providers.php`. Module packages own `module.php` manifests (nav, hub route, live prefix, enabled flag, composed plugins, settings defaults). Feature models live under `plugins/<slug>/src/Models` after Waves 5–7.

## Permissions

Stored names stay. See [ADR 0001](adr/0001-core-modules-plugins.md). Enforced in code by `App\Core\Access\PermissionNaming` ([#292](https://github.com/APESCIC/MyAPES-Account/issues/292)).

| Layer | Pattern | Status |
| --- | --- | --- |
| Core | `admin.*`, `staff.access`, `volunteer.access`, `student.access` | **Keep.** Do not rename to `core.*` in this epic. |
| Plugin in a module | `{module}.{plugin}.{ability}` | **Keep.** Example: `apes-cic.recruitment.review-applications`. Built via `PermissionNaming::pluginPermission()`. |
| Module-only | `{module}.{ability}` | Reserved. None exist today. |
| Plugin global | `plugin.{plugin}.{ability}` | Not used. Do not invent a second name for module-scoped abilities. |

Access → Permissions groups the catalogue by **Core / Module / Plugin**. Finer catalogue labels (Accounts, Directory, …) remain as a secondary filter.

Grant preservation: `PermissionGrantMigrator` renames `permissions.name` in place (same id) when an alias map is populated; `PermissionGrantReporter` snapshots role/direct/source grant counts and is printed by `myapes:authorization-check`. The alias map is empty while ADR prefers zero renames.

## URLs

Live URLs stay. Documented and tabled in `App\Core\Http\LegacyRedirectTable` ([#293](https://github.com/APESCIC/MyAPES-Account/issues/293)).

| Kind | Pattern today | Decision |
| --- | --- | --- |
| Core | `/`, `/admin/*`, `/profile`, `/dashboard`, auth, legal, `/change-log`, `/healthz` | Keep |
| Module hub | `/apes-cic`, `/shelter`, `/petcare` | Keep prefixes. Do not switch them to the slugs |
| Plugin inside a module | `/{prefix}/tickets`, `/cases`, `/pets`, `/consultations`, `/apes-cic/recruitment` | Keep. `/pets` stays the pet-profiles path |
| Public plugin | `/recruitment`, `/recruitment/applications*` | Keep. No module prefix |
| Admin plugin settings | `/admin/modules/{subCoreKey}/{moduleKey}/settings` | Keep |
| Legacy | `/superadmin/*`, `/admin/{groups,roles,permissions}`, `/{prefix}/pet-profiles` | **301** permanent redirects to canonical Admin / pets URLs |

Placeholder rows in `LegacyRedirectTable` record paths that Waves 5–7 will move into package route files without changing the URI. A 301 is registered only when a path actually moves.

## Areas

The app has three areas ([#464](https://github.com/APESCIC/MyAPES-Account/issues/464)). `App\Support\Navigation\WorkspaceNavigation` builds one menu panel per area. Hiding a link is never the security boundary: each route keeps its own middleware.

| Area | Who | Home | Help |
| --- | --- | --- | --- |
| Public | Anyone, signed in or not | `/` (signed-in users go to `/dashboard`) | `/help` (public guide) |
| Staff | Every signed-in account; labelled **Staff** for staff, volunteers, students and administrators, and **Account** for public users | `/dashboard` | `/help/staff` (staff guide, staff roles only) |
| Admin | Administrators and anyone granted an `admin.*` permission | `/admin` | — |

The Staff | Admin switch only appears when a user can use both panels.

## Forms hub registry

`App\Core\Forms\FormRegistry` holds every public or embeddable form the Admin → Forms hub lists ([#988](https://github.com/APESCIC/MyAPES.Account/issues/988)). Core owns the registry; modules and plugins register definitions from their service providers the same way as `ManagedListRegistry`. Forms whose owner module or plugin is disabled are hidden automatically.

Example — register a form from a plugin's `boot()`:

```php
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;

app(FormRegistry::class)->register('tickets.open-a-ticket', static fn (): FormDefinition => new FormDefinition(
    key: 'tickets.open-a-ticket',
    name: __('tickets::forms.open_a_ticket'),
    type: FormDefinition::TYPE_TICKET,
    ownerModule: null,
    ownerPlugin: 'tickets',
    publicUrl: route('tickets.public.index'),
    status: FormDefinition::STATUS_LIVE,
    submissionsUrl: null,
    embeddable: false,
));
```

Adding a new form needs only a registration like this in its plugin (or Core provider). Core never imports a Module or Plugin class.

## Release history and change log hub

| Layer | Role |
| --- | --- |
| Git (`changelog/releases/vX.Y.Z.json`) | Source of truth for public release copy; authored with `php artisan myapes:changelog-prepare` |
| Git (`resources/data/releases.json`) | Generated compatibility aggregate; not hand-edited |
| Database (`releases` table) | Production projection for `/change-log` when `MYAPES_CHANGELOG_USE_DATABASE=true` |
| Deploy | `activate-release.sh` runs `php artisan myapes:releases-sync` after migrations |

Local development uses Laravel Herd (never Laragon). There is no Admin UI to edit releases. Hub interaction patterns follow APES Newsroom as a reference only.

## What is out of this document

Behaviour changes, UX redesigns, RBAC redesign, renaming `shelter_cases` for tidiness, and string extraction ([#264](https://github.com/APESCIC/MyAPES-Account/issues/264)). Those stay in their own issues.
