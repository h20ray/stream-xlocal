---
description: Review all uncommitted changes and report issues found. Report only — no fixes.
---

Review all **uncommitted changes** on the current branch and produce a complete pre-PR review report. **Do not edit any files.**

Run `git status --short` to identify changed files, then review them **on `ongoing`** (this repo uses a two-branch model — `main` is production, `ongoing` is the working branch).

Review every affected file across Vue, TypeScript, PHP, Laravel, and any other language in the project for:

- bugs and regressions
- memory leaks, timer accumulation (setInterval/setTimeout/MutationObserver/ResizeObserver/IntersectionObserver/BroadcastChannel/WebSocket/subscriptions created without cleanup in onUnmounted/beforeUnmount/onBeforeUnmount)
- race conditions, async/await issues, stale responses overwriting newer state, missing cancellation/abort
- missing null/undefined guards, unsafe `.value` / nested property / array access
- missing error handling around fetch, Axios, API calls, router navigation, promises, database operations
- stale reactive state, watcher/composable lifecycle problems, event-listener/observer/subscription cleanup
- legacy Vuex references, legacy mixins, unused stores
- DRY violations, duplicated logic, copy-pasted components
- monolithic components/classes/services
- UI/UX inconsistencies, missing i18n translations, missing loading/empty/error states, accessibility issues
- TypeScript/type-safety problems, PHP/Laravel issues, security concerns, performance regressions
- dead code, incorrect API contracts
- anything likely to fail CI or cause production problems

If a monolithic file or component is found, identify the exact filename and propose how to split it into components, composables, services, helpers, stores, types, or other modules, including the related filenames to create or modify.

For each finding report exactly: **file path, line number, severity (`HIGH` / `MED` / `LOW`), one-line description, and a concrete recommended fix.** Rank findings highest to lowest severity. Anchor every finding to a specific changed line — no vague suggestions, style preferences, or speculative concerns.

Do **not** claim CI passed — you are not running checks. Report only. If the developer approves fixes, run `/pr` to apply and verify them.
