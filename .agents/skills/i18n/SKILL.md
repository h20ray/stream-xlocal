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

Translations live under `resources/js/locales/` (loaded by `resources/js/lib/i18n.ts`, which globs `../locales/*/*.json` and `../locales/*/*/*.json`) — **never** a single monolithic JSON.

```
resources/js/locales/
  en/                   ← English (source / fallback)
    auth.json  banner.json  common.json  dashboard.json  front.json
    menu.json  partner.json player.json  profile.json  ptcg.json
    reward.json rewards.json settings.json users.json xpet.json
    radio/            ← sub-namespaces for the radio domain
      admin.json  analytics.json  categories.json  imports.json
      integrations.json  monitoring.json  plugins.json  settings.json  stations.json
  id/                   ← Indonesian — same set of files, matching keys
```

Key format: **`$t('namespace.key')`**. The first segment before `.` is the filename (`{namespace}.json`); when it matches the `radio/` subfolder, the second segment is the file inside `radio/`; the rest is the JSON path into that file. Two-level namespaces resolve as `namespace.subnamespace.key` → `en/namespace/subnamespace.json`.

| `$t()` call                     | File resolved              | JSON path        |
| ------------------------------- | -------------------------- | ---------------- |
| `$t('menu.home')`               | `en/menu.json`             | `.home`          |
| `$t('radio.plugins.top_chart')` | `en/radio/plugins.json`    | `.top_chart`     |
| `$t('xpet.dock.title')`         | `en/xpet.json`             | `.dock.title`    |

## Adding a New Key

1. Identify the correct namespace file (e.g. `front.json` for public pages, `radio/{domain}.json` for radio admin domains, `xpet.json` for the XPet module).
2. Add the key to **both** `en/{namespace}.json` and `id/{namespace}.json` (and both `en/radio/{domain}.json` + `id/radio/{domain}.json` for radio keys) in the same change.
3. Keys within each file are **alphabetically sorted**. Insert the new key at the correct position.
4. Use the key with the namespace prefix: `$t('namespace.new_key')`.

Note: both `reward.json` (admin-facing strings, used by `useListeningSession.ts`) and `rewards.json` (hub/nav strings) exist — check which one the surrounding code uses before adding keys; do not mix them up.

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
- [ ] Computed properties that return display text use `this.$t()`
- [ ] New `t()` / `$t()` keys exist in both `en/` and `id/` namespace files
- [ ] `audit-translations.js` reports **0 missing keys**
