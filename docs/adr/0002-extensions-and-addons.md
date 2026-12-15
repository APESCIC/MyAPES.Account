# ADR 0002: Extensions and Add-ons

- **Status:** Accepted
- **Date:** 2026-12-12
- **Issue:** [#1091](https://github.com/APESCIC/MyAPES.Account/issues/1091)
- **Epic:** [#1090](https://github.com/APESCIC/MyAPES.Account/issues/1090) (milestone v0.89.0)
- **Extends:** [ADR 0001](0001-core-modules-plugins.md)

## Context

ADR 0001 fixed three layers: **Core > Modules > Plugins**. Admins still need one place to see and manage installable integrations (TinyMCE, reCAPTCHA, and later peers) and features that live inside a single plugin (for example Recruitment forms in v0.90.0).

Until this record, the glossary treated “add-on” as a synonym to avoid for Plugin. Decision P2 on epic #1090 reclaims **Add-on** for installable integrations. Decision P3 places per-plugin form builders as **Extensions** that reuse the shared forms engine — those builders ship in v0.90.0; this milestone only defines the layer and registries.

`App\Core\Extensions` already means the platform package machinery (module and plugin manifests, enablement, `ExtensionVersion`). New PHP namespaces must not collide with that folder.

## Decision

The application has five layers, in this order: **Core > Modules > Plugins > Extensions > Add-ons**.

ADR 0001’s three-layer dependency rules stay. This record only adds Extension and Add-on.

### Extension

A feature package hosted by exactly one plugin. It depends on Core contracts and on its host plugin’s public surface. It must not import a second plugin or any module. Enablement follows the host plugin: when the host is disabled everywhere, its extensions are hidden.

PHP lives under `App\Core\PluginExtensions` for contracts and the registry (not under `App\Core\Extensions`). Host implementations live in the host plugin, for example `Plugins\Recruitment\PluginExtensions\…`.

Form-set Extensions (`kind` = `form-set`) ship product forms from v0.90.0 (`recruitment.forms`, `tickets.forms`). Admin catalogue and plugin detail may still list planned extensions as not shipped.

### Add-on

An installable integration configured through Admin (settings, health tester, enablement). Add-ons are not Plugins. Today’s Integrations (`IntegrationRegistry`, TinyMCE, reCAPTCHA) become the first Add-ons without changing stored settings keys (`integration_{key}` groups stay).

PHP lives under `App\Core\Addons`. Existing Admin Integrations URLs and settings keys stay until an explicit later rename.

### Control centre and catalogue

Admin overview becomes the **Control centre** (same `/admin` URL). A five-tab **Catalogue** lists Core, Modules, Plugins, Extensions, and Add-ons. Existing Admin → Modules and Admin → Plugins screens remain; the catalogue links to them.

### Vocabulary

| Canonical | Meaning | Avoid |
| --- | --- | --- |
| Extension | Feature hosted by one plugin | Calling a Plugin or Add-on an Extension |
| Add-on | Installable integration | Using “add-on” as the primary label for a Plugin |
| Control centre | Admin overview at `/admin` | Inventing a second admin home |
| Catalogue | Five-tab package list | Replacing Modules or Plugins indexes |

UI labels: [docs/glossary.md](../glossary.md) and `lang/en_GB/terms.php`. Layer names: [docs/architecture.md](../architecture.md).

## Alternatives considered

### Do nothing

Keep three layers and leave Integrations as a settings tab only. Rejected: admins cannot see Core through Add-ons in one catalogue, and “add-on” remains ambiguous with Plugin.

### Call integrations Plugins

Register TinyMCE and reCAPTCHA as plugins under `plugins/`. Rejected: they are not reusable features enabled per module; they are platform integrations with settings groups. Folding them into Plugin enablement would blur ADR 0001.

### Put contracts under `App\Core\Extensions`

Reuse the existing Extensions folder for the new registries. Rejected: that namespace already means module/plugin platform packages and `ExtensionVersion`. Colliding names would confuse architecture scans and reviewers.

### Five-tab catalogue replaces Modules and Plugins pages

Rejected (epic out of scope): do not replace Admin → Modules or Admin → Plugins; link from the catalogue instead.

## Consequences

- Docs, glossary, CI synonym checks, and new code use Extension and Add-on as defined here.
- Registries, Control centre, and catalogue land in the rest of v0.89.0 (#1092–#1098).
- Form-set Extensions (`form-set` kind) ship in v0.90.0 as product Extensions on Recruitment and Tickets; earlier milestones only defined the layer and may have shown honest empty or “not shipped” UI.
- Stored settings keys, permission strings, and Integrations URLs are preserved unless a later issue renames them explicitly.
- Architecture tests gain rules that an Extension must not import a second plugin or a module (#1092 / #1097).
