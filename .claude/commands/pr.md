---
description: Review all uncommitted changes, fix all valid issues found, run full CI-equivalent validation, prepare PR.
---

Based on all **uncommitted changes**, perform a complete pre-PR review, fix valid issues, and prepare the changes for a clean PR. Review all affected files across **Vue, TypeScript, PHP, Laravel, and any other programming language used in the project** and identify potential bugs, regressions, memory leaks, timer accumulation, race conditions, async/await issues, missing null/undefined guards, missing error handling, API/router failures, stale reactive state, watcher/composable lifecycle problems, event-listener/observer/subscription cleanup issues, legacy Vuex references, legacy mixins, DRY violations, duplicated logic, monolithic components/classes/services, UI/UX inconsistencies, missing i18n translations, missing loading/empty/error states, accessibility issues, TypeScript/type-safety problems, PHP/Laravel issues, security concerns, performance regressions, dead code, incorrect API contracts, and anything likely to fail CI or cause production problems. If a monolithic file or component is found, identify the exact filename and propose how it should be split into appropriate components, composables, services, helpers, stores, types, or other modules, including the related filenames that should be created or modified.

**You are allowed to edit the uncommitted changes:** fix all valid and actionable issues you find while preserving the intended behavior and following the project's existing architecture and conventions; do not make unnecessary refactors or unrelated changes.

Work only on `ongoing`. Run `git status --short` first to identify the changed files and scope the review to them (this repo uses a two-branch model — `main` is production, `ongoing` is the working branch).

Example concrete issues to hunt (anchor each to a specific file:line):

- **Timers/listeners** — `setInterval` / `setTimeout` / `addEventListener` / `MutationObserver` / `ResizeObserver` / `IntersectionObserver` / `BroadcastChannel` / WebSocket / subscriptions created without cleanup in `onUnmounted` / `beforeUnmount` / `onBeforeUnmount`. Watchers or callbacks that recreate timers without clearing the previous instance (accumulation).
- **Race conditions** — concurrent fetches where a stale response overwrites newer state; missing cancellation/abort; incorrect loading-state toggling.
- **Null/undefined guards** — unsafe `.value`, nested property access on API responses, array indexing, optional data, PHP nullable values, external input assumptions.
- **Error handling** — `fetch`/Axios/API calls/router navigation/promises/database operations without try/catch or `.catch`, swallowing errors.
- **Vuex/mixins** — `useStore`, `mapState`, `mapGetters`, `mapActions`, `mapMutations`, direct Vuex imports, unused stores, legacy mixins (project uses Composition API + composables, no Pinia).
- **i18n** — hardcoded user-facing strings where `t()` / `$t()` should be used; new keys must be added to **both** `en/` and `id/` locale files (alphabetically sorted). Verify with `node resources/js/build/audit-translations.js` → `Total: 0 unique missing keys`.
- **Monoliths** — single-file components/classes/services over ~300-400 lines; propose splits into subfolder components / composables / sub-controllers per the Modular Architecture rules.
- **Dead code / types** — unused imports, debug statements, unsafe casts, incorrect TypeScript types, incorrect API contracts.

After fixing the code, run the full local CI-equivalent validation — every check from `.github/workflows/tests.yml` and `.github/workflows/lint.yml`:

1. `npm run build` — exit 0
2. `npm run types:check` — exit 0 (vue-tsc)
3. `npm run lint:check` — no errors (warnings OK)
4. `npm run format:check` — Prettier reports no changes to files you touched
5. `node resources/js/build/audit-translations.js` — `Total: 0 unique missing keys`
6. `composer validate` — exit 0
7. `composer audit` — 0 vulnerabilities
8. `composer types:check` — exit 0 (PHPStan/larastan level 7, **0 errors**; use `phpstan-baseline.neon`, don't add to the baseline for new issues)
9. `vendor/bin/pint` — fix formatting on files you touched (run `vendor/bin/pint --dirty --format agent`, not `--test`)
10. `php artisan test` — all passed, 0 failures, 0 errors (PHPUnit; for a subset use `--compact --filter=testName`)

If any check fails, investigate the root cause, fix it, and run the failed check again until everything passes. Do not dismiss failures as pre-existing unless the file is confirmed untouched and CI was already failing on that exact check before your changes.

Then review the final diff again (`git diff --stat` + `git diff` on touched files) to ensure no accidental changes, debug statements, unused imports, formatting issues, regressions, or unresolved problems.

Finally prepare the changes for the PR and provide a concise final report containing:

- files changed
- important fixes made
- tests/checks executed and their results
- any remaining risks or technical debt
- a recommended PR title and description (conventional style, e.g. `fix(player): ...`, `feat(radio): ...`)

Do not claim that CI passed unless the checks were actually executed successfully. Do **not** commit, push, or open the PR — report only; the developer decides next steps.
