---
name: i18n
description: 'ACTIVATE when creating or editing any Vue component, Blade template, or PHP file that contains user-visible text. Trigger on: any new UI text, labels, buttons, headings, placeholders, alerts, toasts, descriptions, alt text, or computed properties returning display strings. Also activate when the user says: translation, i18n, locale, language, Indonesian, English, or mentions resources/js/languages/. This skill enforces the no-hardcoded-strings rule and the namespaced translation file structure.'
license: MIT
metadata:
    author: project
---

# i18n: No Hardcoded User-Facing Strings

All user-visible text must use `t("key")` or `$t("key")` — no raw strings in templates, placeholders, labels, alt text, or computed returns. This includes button labels, headings, hints, descriptions, alerts, and toasts. The only exceptions are: debug-only text, values that come from the API/backend (product names, branch names, user-entered data), and interpolation variables.

## File Structure (Namespaced, Two Locales)

Translations are split into per-namespace files — **never** a single monolithic JSON.

```
resources/js/languages/
  en/                   ← English (source / fallback)
    menu.json
    label.json
    button.json
    attendance.json
    message.json
    ... (44 namespace files)
  id/                   ← Indonesian
    menu.json           ← same set of files, matching keys
```

Key format: **`$t('namespace.key')`**. The first segment before `.` is the filename (`{namespace}.json`), the rest is the JSON path into that file. Examples:

| `$t()` call                           | File resolved        | JSON path                |
| ------------------------------------- | -------------------- | ------------------------ |
| `$t('menu.home')`                     | `en/menu.json`       | `.home`                  |
| `$t('attendance.help.overview')`      | `en/attendance.json` | `.help.overview`         |
| `$t('cog_help.ingredients.faqs.0.q')` | `en/cog_help.json`   | `.ingredients.faqs[0].q` |

## Adding a New Key

1. Identify the correct namespace file (e.g., `button.json` for action labels, `label.json` for field labels, `message.json` for user-facing messages/toasts).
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
- [ ] Computed properties that return display text use `this.$t()`
- [ ] New `t()` / `$t()` keys exist in both `en/` and `id/` namespace files
- [ ] `audit-translations.js` reports **0 missing keys**
