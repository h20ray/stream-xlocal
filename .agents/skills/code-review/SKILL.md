---
name: code-review
description: 'Use when reviewing a diff, PR, or change for correctness, security, or quality. Trigger on: review, code review, diff, pull request review, PR review, bug, security issue, race condition, N+1, regression, cleanliness.'
license: MIT
metadata:
    author: project
---

# Code Review

## What to look for

- **Correctness** — logic errors, off-by-one, wrong operators, bad null handling, unsorted data.
- **Security** — missing authorization, mass assignment, SQL injection, XSS, exposed secrets, unsafe input, path traversal, file uploads.
- **Data risks** — N+1 queries, unguarded writes, race conditions, broken transactions, lost updates.
- **i18n gaps** — hardcoded user-facing strings that bypass `t()` / `$t()`.
- **Architecture** — premature abstractions, god controllers, monolithic files, duplicate logic. Monolith-first + DRY + YAGNI (see [[architecture-development]]).
- **CI risks** — schema without a migration, type errors PHPStan/vue-tsc would flag, translation keys missing from a locale file.

## Ground rules

- Server-side authorization is always authoritative — never trust client state.
- Verify the claim against the actual repo before reporting it. No guessing (bootstrap rule).
- Avoid speculative/uncertain findings. Report real problems with file + line + severity + a concrete fix.
- This is a review pass: do not weaken assertions or delete tests to make them pass.

## Workflow

For the pre-PR ritual use the `/pre-pr` and `/pr` commands — `pre-pr` reports only, `pr` fixes valid issues then runs the full CI-equivalent suite. See `CLAUDE.md` → Slash Commands.
