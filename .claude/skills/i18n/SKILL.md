---
name: i18n
description: 'ACTIVATE when creating or editing any Vue component, Blade template, or PHP file that contains user-visible text. Trigger on: any new UI text, labels, buttons, headings, placeholders, alerts, toasts, descriptions, alt text, or computed properties returning display strings. Also activate when the user says: translation, i18n, locale, language, Indonesian, English, or mentions resources/js/locales/. This skill enforces the no-hardcoded-strings rule and the namespaced translation file structure.'
license: MIT
metadata:
    author: project
---

# i18n: No Hardcoded User-Facing Strings

All user-visible text must use `t("key")` or `$t("key")` — no raw strings in templates, placeholders, labels, alt text, or computed returns. This includes button labels, headings, hints, descriptions, alerts, and toasts. The only exceptions are: debug-only text, values that come from the API/backend (product names, branch names, user-entered data), and interpolation variables.

## File Structure (Namespaced, Two Locales)

Translations are split into per-namespace files — **never** a single monolithic JSON. The `radio` namespace splits further per-domain inside `locales/{locale}/radio/`.

```
resources/js/locales/
  en/                   ← English (source / fallback)
    auth.json
    banner.json
    common.json
    dashboard.json
    front.json
    menu.json
    partner.json
    player.json
    settings.json
    users.json
    radio/              ← radio/ subfolder namespace
      admin.json        ← maps to radio.admin.*
      analytics.json    ← maps to radio.analytics.*
      categories.json   ← maps to radio.categories.*
      imports.json      ← maps to radio.imports.*
      integrations.json ← maps to radio.integrations.*
      monitoring.json   ← maps to radio.monitoring.*
      plugins.json      ← maps to radio.plugins.*
      settings.json     ← maps to radio.settings.*
      stations.json     ← maps to radio.stations.*
  id/                   ← Indonesian
    auth.json           ← same set of files, matching keys
```

Key format: **`$t('namespace.key')`**. The first segment before `.` is either the filename (`{namespace}.json`) or root subfolder (`radio/{domain}.json` -> `radio.{domain}.*`), the rest is the JSON path. Examples:

| `$t()` call                          | File resolved           | JSON path         |
| ------------------------------------ | ----------------------- | ----------------- |
| `$t('menu.home')`                    | `en/menu.json`          | `.home`           |
| `$t('front.chart.title')`            | `en/front.json`         | `.chart.title`    |
| `$t('radio.plugins.top_chart.desc')` | `en/radio/plugins.json` | `.top_chart.desc` |

## Adding a New Key

1. Identify the correct namespace file (e.g., `front.json` for public-facing site text, `radio/plugins.json` for radio plugins in the admin CMS, `common.json` for shared labels/actions, `menu.json` for navigation).
2. Add the key to **both** `en/{namespace}.json` and `id/{namespace}.json` in the same change.
3. Keys within each file are **alphabetically sorted**. Insert the new key at the correct position.
4. Use the key with the namespace prefix: `$t('namespace.new_key')`.

## Verification Gate — Audit Before Marking Done

```bash
node resources/js/build/audit-translations.js
```

**Expected output:** `Total: 0 unique missing keys`. If the audit reports missing keys, fix them before marking the task complete. This catches keys used in code but absent from the locale files.

The audit also reports:

- **Dynamic keys** — flagged for manual review (patterns like `$t('menu.' + item.language)` can't be statically verified).
- **Dead keys** — keys in locale files never referenced in code. Advisory only; many are accessed dynamically via configs or database records.

## Checklist Before Marking a Component Done

- [ ] No bare Indonesian words in templates (`Batal`, `Simpan`, `Pilih`, `Tutup`, `Baru`, etc.)
- [ ] No bare English UI labels in templates (`Manage Stock`, `Save`, `Search`, etc.) unless they come from API data
- [ ] No hardcoded placeholder strings on inputs
- [ ] Computed properties that return display text use `t()` (from `useI18n()`) or `$t()`
- [ ] New `t()` / `$t()` keys exist in both `en/` and `id/` namespace files
- [ ] `audit-translations.js` reports **0 missing keys**
