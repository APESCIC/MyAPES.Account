# Hard-coded UI string inventory

Generated for [#266](https://github.com/APESCIC/MyAPES-Account/issues/266). This is a checklist for Language extraction children — **do not** treat it as a mandate to extract everything in one PR.

Regenerate:

```bash
php artisan lang:inventory --write
```

Scanner: `App\Services\Localisation\HardCodedStringScanner` (reusable by [#276](https://github.com/APESCIC/MyAPES-Account/issues/276)).
Allow-list: `config/lang_inventory.php` → `allowlist`.
Machine JSON (gitignored under storage): `storage/app/lang-inventory.json`.

## Section index (extraction children)

| Extraction issue | Inventory section | Anchor |
| --- | --- | --- |
| [#268](https://github.com/APESCIC/MyAPES-Account/issues/268) Public | [Public](#public-268) + [Plugin: Recruitment](#plugin-recruitment) (public views) + [Plugin: Pet Profiles](#plugin-pet-profiles) | `docs/i18n-inventory.md#public-268` |
| [#269](https://github.com/APESCIC/MyAPES-Account/issues/269) APES CIC staff | [APES CIC staff](#apes-cic-staff-269) + [Cases](#plugin-cases) + [Tickets](#plugin-tickets) + [Consultations](#plugin-consultations) + Recruitment staff views | `docs/i18n-inventory.md#apes-cic-staff-269` |
| [#270](https://github.com/APESCIC/MyAPES-Account/issues/270) Admin shell | [Admin shell](#admin-shell-270) | `docs/i18n-inventory.md#admin-shell-270` |
| [#271](https://github.com/APESCIC/MyAPES-Account/issues/271) Auth / mail / flash | [Auth / emails / notifications / flash / validation](#auth-emails-flash-validation-271) | `docs/i18n-inventory.md#auth-emails-flash-validation-271` |

## Totals

| Area | Count |
| --- | ---: |
| [Public](#public-268) | 0 |
| [APES CIC staff](#apes-cic-staff-269) | 0 |
| [Admin shell](#admin-shell-270) | 1 |
| [Auth / emails / notifications / flash / validation](#auth-emails-flash-validation-271) | 0 |
| [Plugin: Cases](#plugin-cases) | 0 |
| [Plugin: Tickets](#plugin-tickets) | 0 |
| [Plugin: Recruitment](#plugin-recruitment) | 5 |
| [Plugin: Consultations](#plugin-consultations) | 0 |
| [Plugin: Pet Profiles](#plugin-pet-profiles) | 0 |
| [Other / unclassified](#other-unclassified) | 0 |
| **All (inventory)** | **6** |
| Allow-listed (omitted below) | 87 |

_Generated at 2026-12-12T15:20:22+00:00_

<a id="public-268"></a>

## Public

Path anchor for children: `docs/i18n-inventory.md#public-268` — extraction [#268](https://github.com/APESCIC/MyAPES-Account/issues/268).

_No hard-coded findings in this area (or all allow-listed)._

<a id="apes-cic-staff-269"></a>

## APES CIC staff

Path anchor for children: `docs/i18n-inventory.md#apes-cic-staff-269` — extraction [#269](https://github.com/APESCIC/MyAPES-Account/issues/269).

_No hard-coded findings in this area (or all allow-listed)._

<a id="admin-shell-270"></a>

## Admin shell

Path anchor for children: `docs/i18n-inventory.md#admin-shell-270` — extraction [#270](https://github.com/APESCIC/MyAPES-Account/issues/270).

| File | Line | Kind | Snippet | Suggested key | Target |
| --- | ---: | --- | --- | --- | --- |
| `resources/views/admin/forms/partials/create-volunteer-form.blade.php` | 5 | `blade.text` | isEmpty()) | `admin.create-volunteer-form.is_empty` | `lang/en_GB/admin.php` |

**Section total:** 1

<a id="auth-emails-flash-validation-271"></a>

## Auth / emails / notifications / flash / validation

Path anchor for children: `docs/i18n-inventory.md#auth-emails-flash-validation-271` — extraction [#271](https://github.com/APESCIC/MyAPES-Account/issues/271).

_No hard-coded findings in this area (or all allow-listed)._

<a id="plugin-cases"></a>

## Plugin: Cases

Path anchor for children: `docs/i18n-inventory.md#plugin-cases` — extraction [#269](https://github.com/APESCIC/MyAPES-Account/issues/269).

_No hard-coded findings in this area (or all allow-listed)._

<a id="plugin-tickets"></a>

## Plugin: Tickets

Path anchor for children: `docs/i18n-inventory.md#plugin-tickets` — extraction [#269](https://github.com/APESCIC/MyAPES-Account/issues/269).

_No hard-coded findings in this area (or all allow-listed)._

<a id="plugin-recruitment"></a>

## Plugin: Recruitment

Path anchor for children: `docs/i18n-inventory.md#plugin-recruitment` — extraction [#268](https://github.com/APESCIC/MyAPES-Account/issues/268).

| File | Line | Kind | Snippet | Suggested key | Target |
| --- | ---: | --- | --- | --- | --- |
| `plugins/recruitment/resources/views/embed/denied.blade.php` | 1 | `blade.attribute.title` | $form->name | `recruitment::ui.denied.form_name` | `plugins/recruitment/lang/en_GB/ui.php` |
| `plugins/recruitment/resources/views/embed/form.blade.php` | 9 | `blade.attribute.title` | $form->name | `recruitment::ui.form.form_name` | `plugins/recruitment/lang/en_GB/ui.php` |
| `plugins/recruitment/resources/views/embed/inactive.blade.php` | 1 | `blade.attribute.title` | $form->name | `recruitment::ui.inactive.form_name` | `plugins/recruitment/lang/en_GB/ui.php` |
| `plugins/recruitment/resources/views/embed/preview-received.blade.php` | 1 | `blade.attribute.title` | $form->name | `recruitment::ui.preview-received.form_name` | `plugins/recruitment/lang/en_GB/ui.php` |
| `plugins/recruitment/resources/views/embed/success.blade.php` | 1 | `blade.attribute.title` | $form->name | `recruitment::ui.success.form_name` | `plugins/recruitment/lang/en_GB/ui.php` |

**Section total:** 5

<a id="plugin-consultations"></a>

## Plugin: Consultations

Path anchor for children: `docs/i18n-inventory.md#plugin-consultations` — extraction [#269](https://github.com/APESCIC/MyAPES-Account/issues/269).

_No hard-coded findings in this area (or all allow-listed)._

<a id="plugin-pet-profiles"></a>

## Plugin: Pet Profiles

Path anchor for children: `docs/i18n-inventory.md#plugin-pet-profiles` — extraction [#268](https://github.com/APESCIC/MyAPES-Account/issues/268).

_No hard-coded findings in this area (or all allow-listed)._

<a id="other-unclassified"></a>

## Other / unclassified

Path anchor for children: `docs/i18n-inventory.md#other-unclassified`.

_No hard-coded findings in this area (or all allow-listed)._

## Allow-list / false positives

Configured in `config/lang_inventory.php`. Matches are omitted from the tables above so extraction PRs stay focused. CI (#276) should load the same config when warning on new hard-coded strings.

Common categories: HTTP method tokens, digit-only snippets, HTML entities, decorative glyphs, long path/FQCN-like tokens without spaces.

## Design notes for #276

1. Call `HardCodedStringScanner::scan()` (or `inventoryFindings()`).
2. Prefer report-only warnings on **changed files** until extraction waves finish.
3. Re-use `config/lang_inventory.php` allow-list — do not fork a second list.
4. Optional: diff against committed JSON snapshot when one is published for CI.
