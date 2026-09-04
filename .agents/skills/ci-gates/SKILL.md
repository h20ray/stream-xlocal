---
name: ci-gates
description: "ACTIVATE before merging or opening a PR. Run the full CI gate suite to verify every check from .github/workflows/tests.yml passes with zero failures. Trigger when the user says: merge, merging, open a PR, do PR, before merging, CI, CI gates, run checks, verify CI, pre-merge, or any phrase about merging ongoing into main. Also activate after completing a feature when the user says 'that's done' or similar wrap-up signals — run the gates proactively before asking if they want a PR."
license: MIT
metadata:
    author: project
---

# CI Gates

Before merging `ongoing` → `main`, run every check from `.github/workflows/tests.yml` and confirm zero failures. The CI on `main` must be green — if it's already red from a prior merge, fix it before merging anything new.

## The Quality Gates

CI (`.github/workflows/tests.yml`, PHP 8.4 / Node 24) runs ten checks. Three extra gates below are local-only (run via `composer ci:check` for the npm ones, or individually). Run all of them in order — do not skip any.

**CI-enforced gates (from `.github/workflows/tests.yml`):**

| #   | Command                                                  | Pass criteria                                        |
| --- | -------------------------------------------------------- | ---------------------------------------------------- |
| 1   | `npm run build`                                          | Exit 0 (Vite bundle compiles cleanly)                |
| 2   | `npm run types:check`                                    | Exit 0 (Vue TypeScript check)                        |
| 3   | `npm run test:frontend`                                  | All Vitest frontend tests pass                       |
| 4   | `node resources/js/build/audit-translations.js`          | `Total: 0 unique missing keys`                       |
| 5   | `node resources/js/build/audit-admin-layouts.js`         | Exit 0 (0 layout violations)                         |
| 6   | `composer validate`                                      | Exit 0                                               |
| 7   | `composer audit`                                         | 0 vulnerabilities                                    |
| 8   | `composer types:check` (or `vendor/bin/phpstan analyse`) | Exit 0 (PHPStan / Larastan PHP type analysis)        |
| 9   | `php artisan test`                                       | All passed, 0 failures, 0 errors                     |

**Local-only extras (`.github/workflows/lint.yml` runs these on lint CI; run locally too):**

| #   | Command                        | Pass criteria                                                                                                        |
| --- | ------------------------------ | -------------------------------------------------------------------------------------------------------------------- |
| 10  | `composer lint` (pint)         | `PASS` — pre-existing issues in files NOT touched by the PR are non-blocking, but any file you changed MUST be clean |
| 11  | `npm run format:check`         | `PASS` — Prettier formatting clean                                                                                   |
| 12  | `npm run lint:check`           | Exit 0, no errors (warnings are OK)                                                                                  |

CI has `paths-ignore` for `**.md`, `docs/**`, `.agent/**`, `.agents/**`, `.claude/**` — docs-only PRs skip CI entirely. Note CI runs `php artisan test` (not `--parallel`); use `--parallel` locally for speed if you prefer.

## Rules

- **Do not run a subset.** All gates must pass.
- **Do not dismiss failures as pre-existing** unless the file is confirmed untouched by the PR AND the CI was already failing on that exact check before your changes. When in doubt, fix it.
- Report results clearly: which gates passed, which failed, and what to fix.
