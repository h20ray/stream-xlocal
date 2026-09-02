---
name: pre-pr
description: 'Report-only pre-PR deep code review of uncommitted changes on the active branch. Scans git status to thoroughly inspect Vue, TypeScript, PHP, and Laravel files for bugs, race conditions, memory leaks, unsafe accesses, missing error handling, monolithic files, i18n gaps, and type safety issues. Strictly report-only: no edits, no commits, no automated PR creation.'
license: MIT
metadata:
    author: project
---

# Pre-PR: Read-Only Code Review & Audit

`/pre-pr` is a **report-only** inspection of all uncommitted and untracked changes on `ongoing`. It performs a deep static inspection across all affected code files without modifying the working tree, creating commits, or opening PRs.

## Purpose & Boundaries

- **Report-only**: Does not modify files, stage changes, commit, or push.
- **Deep code review**: Thoroughly audits every changed/added file for bugs, memory leaks, unhandled promises, lifecycle issues, monolithic structures, accessibility, and type safety.
- **Workflow separation**:
    - `/pre-pr`: Read-only deep code quality review & findings report.
    - `/pr`: Execute full quality gates suite (Pint, Prettier, TypeScript, PHPStan, Tests, Build), apply verified fixes, and prepare/open the PR.

## Review Criteria

Every modified and untracked file is inspected against:

1. **Bugs & Regressions**: Logic errors, edge case failures, unhandled return values, broken control flow.
2. **Async & Race Conditions**: Missing `AbortController` or cancellation on rapid user interactions, stale async state, out-of-order responses.
3. **Memory Leaks & Cleanup**: Timers (`setInterval`, `setTimeout`), event listeners (`window`, `document`, audio element), Web Audio contexts, observers (`ResizeObserver`, `IntersectionObserver`), or subscriptions not disposed in `onUnmounted()` / `beforeUnmount`.
4. **Null Safety**: Unsafe access to `.value`, nested properties, or array indexes without optional chaining (`?.`) or fallback defaults.
5. **Error Handling**: Unhandled exceptions in promises, `fetch` / HTTP calls, JSON parsing, Audio API calls, or database operations.
6. **Reactivity & Lifecycle**: Reactive state mutability, watcher flush timing, circular dependencies, duplicated stores/composables.
7. **Monolithic Architecture**: Files exceeding single-responsibility limits (~300-400 lines max), recommending clean sub-component/composable split plans when needed.
8. **i18n & Localization**: Hardcoded user-visible text, missing translation keys in `en` or `id` namespaces, raw placeholders or alert messages.
9. **UI/UX & Accessibility**: Missing loading/empty/error states, missing keyboard navigation, ARIA attributes, color contrast.
10. **PHP & Laravel Best Practices**: N+1 queries, unvalidated request inputs, non-idiomatic Laravel structures, strict return types, Constructor Promotion.

## Output Format

Report findings ranked by severity (**HIGH** → **MED** → **LOW**), followed by a clean summary:

```markdown
### 🔍 Pre-PR Code Review Report

#### 🚨 High Severity

- **[file.ext:L123](file:///path/to/file.ext#L123)**: One-line issue description.
    - _Impact_: Why this is a bug or problem.
    - _Recommendation_: Concrete suggested fix.

#### ⚠️ Medium Severity

- **[file.ext:L45](file:///path/to/file.ext#L45)**: One-line issue description.
    - _Impact_: Why this is a potential issue.
    - _Recommendation_: Concrete suggested fix.

#### 💡 Low Severity / Suggestions

- **[file.ext:L88](file:///path/to/file.ext#L88)**: Minor cleanup, naming, or optimization suggestion.

---

### Summary & Next Steps

- Brief summary of code health and architectural cleanliness.
- If approved, use `/pr` to run the CI gate suite and prepare the PR.
```
