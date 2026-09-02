---
description: Review all open PRs, report findings, then if resolved run CI and merge verified PRs into main.
---

Based on all **open PRs** in this project, review every changed file across Vue, TypeScript, PHP, Laravel, and any other programming language used in the repository and hunt for potential bugs or regressions before merging. Review only issues that can be anchored to a specific file and line number, and **do not edit any files**.

Start with `gh pr list --repo h20ray/stream-xlocal` to find open PRs, then `gh pr diff <n>` to inspect each one.

Specifically check for:

1. **Memory leaks** — `addEventListener`, `setInterval`, `setTimeout`, `MutationObserver`, `ResizeObserver`, `IntersectionObserver`, `BroadcastChannel`, subscriptions, WebSocket connections, or other resources created without proper cleanup in `onUnmounted`, `beforeUnmount`, `onBeforeUnmount`, or equivalent lifecycle mechanisms.
2. **Timer accumulation** — watchers, lifecycle hooks, callbacks, or repeated executions creating intervals/timeouts without reliably clearing previous instances.
3. **Race conditions** — asynchronous data loading, concurrent requests, stale responses overwriting newer state, missing cancellation/abort handling, incorrect loading-state management.
4. **Missing null/undefined guards** — unsafe `.value`, nested property access, array access, optional data, API responses, PHP nullable values, assumptions about external input.
5. **Missing/insufficient error handling** — fetch, Axios, API calls, router navigation, promises, async functions, database operations, external services, filesystem operations.
6. **UI inconsistencies and UX problems** — hardcoded user-facing strings where `t()` / `$t()` / i18n should be used, missing loading/empty/error states, inconsistent component behavior, accessibility issues, inconsistent validation/feedback.
7. **DRY violations** — duplicated business logic, repeated API/data transformation logic, copy-pasted components, unnecessary duplicated conditions, opportunities to reuse existing utilities/composables/services.
8. **Leftover/legacy Vuex** — unused stores, `mapState`, `mapGetters`, `mapActions`, `mapMutations`, `useStore`, direct Vuex imports, legacy store patterns (the project uses Composition API + composables, no Pinia).
9. **Other meaningful issues** — incorrect TypeScript types, unsafe casts, stale state, watcher misuse, incorrect Vue reactivity, PHP type errors, authorization/security problems, SQL/query issues, resource leaks, N+1 queries, incorrect validation, Laravel framework misuse, broken API contracts, backwards-compatibility risks, dead code, improper cleanup, performance regressions, logic errors.

For each finding report exactly: **file path, line number, severity (`HIGH` / `MED` / `LOW`), one-line description of the problem, and a concrete recommended fix.** Rank findings from highest to lowest severity and prioritize issues that could cause production bugs, data corruption, security problems, memory/resource leaks, broken functionality, or CI failures. Do not report vague suggestions, style preferences, speculative concerns, or issues that cannot be clearly anchored to a specific changed line. Do not modify any files.

After producing the review, **stop**. Report the findings. Do **not** run checks or merge yet.

Then, if and only if the findings have been resolved by the developer, run the project's relevant CI-equivalent checks locally (from `.github/workflows/tests.yml` and `.github/workflows/lint.yml`):

1. `npm run build` — exit 0
2. `npm run types:check` — exit 0 (vue-tsc)
3. `npm run lint:check` — no errors (warnings OK)
4. `npm run format:check` — Prettier reports no changes to files you touched
5. `node resources/js/build/audit-translations.js` — `Total: 0 unique missing keys`
6. `composer validate` — exit 0
7. `composer audit` — 0 vulnerabilities
8. `composer types:check` — exit 0 (PHPStan/larastan level 7)
9. `vendor/bin/pint --test` — PASS on files you changed
10. `php artisan test` — all passed, 0 failures, 0 errors

Verify they pass, re-check the affected changes, and **only then** proceed with merging the verified PR(s) into `main`. Never merge a PR with unresolved HIGH/MED findings or failing CI checks.

Merge rules (from git-workflow):

- Use `gh pr merge <n> --merge --subject "<descriptive title>"` — never GitHub's default `Merge pull request #N from h20ray/ongoing` (untrackable).
- Never add AI attribution to commit messages or PR descriptions.
- After each merge, the PR branch is `ongoing`; the developer rebases it onto the updated `main` afterward — do not open replacement PRs.
