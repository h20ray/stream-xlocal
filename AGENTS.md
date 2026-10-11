<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5
- inertiajs/inertia-laravel (INERTIA_LARAVEL) - v3
- laravel/fortify (FORTIFY) - v1
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/wayfinder (WAYFINDER) - v0
- larastan/larastan (LARASTAN) - v3
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v12
- @inertiajs/vue3 (INERTIA_VUE) - v3
- tailwindcss (TAILWINDCSS) - v4
- vue (VUE) - v3
- @laravel/vite-plugin-wayfinder (WAYFINDER_VITE) - v0
- eslint (ESLINT) - v9
- prettier (PRETTIER) - v3

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
    - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== prettier/core rules ===

# Prettier Code Formatter (Frontend)

- If you have modified any `.vue`, `.ts`, `.js`, `.json`, `.css`, or `.yaml` files, you must run `npx prettier --write <path-to-modified-file>` (or `npm run format`) before finalizing changes to ensure zero formatting drift.
- Strictly adhere to repo formatting standards: 4-space indentation (`tabWidth: 4`), `singleQuote: true`, `printWidth: 80`, and Tailwind class sorting via `prettier-plugin-tailwindcss`.
- Verify clean formatting with `npm run format:check` before completing tasks.

=== phpunit/core rules ===

# PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should cover all happy paths, failure paths, and edge cases.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

## Running Tests

- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).

=== inertia-vue/core rules ===

# Inertia + Vue

- **shadcn-vue Checkbox Implementation**: Standard `shadcn-vue` components wrap Reka UI (`reka-ui` / `radix-vue`) primitives using `const props = withDefaults(defineProps<CheckboxRootProps & { class?: HTMLAttributes['class'], checked?: boolean | 'indeterminate' }>(), { checked: undefined, modelValue: undefined })`, `const emits = defineEmits<CheckboxRootEmits & { 'update:checked': [value: boolean | 'indeterminate'] }>()`, and `const forwarded = useForwardProps(delegatedProps)`. In Vue views, bind checkboxes using `v-model:checked="form.some_bool"` (or `:checked="form.some_bool"`).
- **Checkbox withDefaults & Uncontrolled Support**: In Vue 3, boolean props default to `false` at runtime when omitted. `Checkbox.vue` must use `withDefaults` with `checked: undefined, modelValue: undefined` so uncontrolled checkboxes (e.g. `<Checkbox id="remember" name="remember" />` inside native/Inertia `<Form>`) operate in uncontrolled mode and toggle state without requiring parent `v-model`.
- **Sibling Label / Checkbox Structure**: Always keep `<Checkbox id="xyz" />` and `<Label for="xyz">` as sibling elements in a flex container (e.g. `<div class="flex items-center space-x-3"><Checkbox id="remember" /><Label for="remember">Remember me</Label></div>`). Never wrap `<Checkbox>` inside `<Label for="...">`, which causes native event collision and double-toggle cancellation.
- **V-Model Binding & Reactive Keys**: When binding checkboxes in Vue templates (`v-model:checked`, `v-model`, or `:checked`), ALWAYS append a reactive `:key` prop (e.g. `:key="form.supports_listeners ? 'enabled' : 'disabled'"`) to ensure Vue's virtual DOM reconciliation re-mounts and updates the component instance when Inertia props, async state, or form values update.
- **Lucide Icons Package**: Always import Lucide icons from `@lucide/vue` (e.g. `import { IconName } from '@lucide/vue'`). The older `lucide-vue-next` package is deprecated and must NEVER be installed or imported.
- **Multipart/Form-Data Request Normalization**: Inertia forms containing file properties (even when null) submit as `multipart/form-data`, which stringifies JS booleans to `"true"` and `"false"`. Laravel request classes (`FormRequest`) MUST convert string booleans in `prepareForValidation()` using `$this->boolean('field_name')` so Laravel's `'boolean'` validation rule passes cleanly.

=== layout consistency and shadcn rules ===

# Design, Layout & shadcn/ui Guidelines

- **Consistent Left-Alignment**: Never use `max-w-5xl mx-auto` or other centering wrapper classes on administrative or setting dashboard views. Standardize the outer layout wrapper using `class="space-y-6 p-6"` to keep all sections aligned with `/admin/radio/settings` and `/admin/radio/plugins`.
- **Card-Based Form Fields**: Group all form items into dedicated, responsive Cards (`<Card>`, `<CardHeader>`, `<CardTitle>`, `<CardContent>`) rather than placing inputs in unstructured divs or long lists.
- **Top-Right Unified Actions**: Save/Submit and Restore buttons should reside in the top-right header area, adjacent to titles and page descriptions, avoiding floating or bottom-docked save configurations.
- **Shared Admin Page Header**: Never hand-roll an `<h1>` page header in an admin page. Use the shared `<AdminPageHeader>` component (`title`, optional `description`, `#title-extra` and `#actions` slots) so title size, description, and top-right action placement stay identical everywhere. Enforced by `audit-admin-layouts.js` (`USE_PAGE_HEADER`).
- **Shared Admin Spacing Scale**: Keep spacing consistent on admin pages using the fixed scale below. Top-level sections are separated ONLY by the parent wrapper's `space-y-6` — never add ad-hoc `mt-*`/`mb-*` between sections. Card content rhythm uses `space-y-4` (headerless cards put `pt-6` on `CardContent`, canonical in `/admin/radio/settings`); card grids use `gap-6`; filter/toolbar rows use `gap-3`; header action clusters use `gap-2`; inline label/input pairs use `space-y-2`.
- **No Shrinking Gutters**: Padding must never decrease at a larger breakpoint (e.g. `px-6 md:px-4` narrows the desktop gutter and misaligns it with the page's fixed `p-6`). Keep gutters constant or growing — enforced by `audit-admin-layouts.js` (`NO_SHRINKING_GUTTER`). The admin top bar (`AppSidebarHeader`) uses a constant `px-6` to align with page content.
- **Shared Admin Table Pagination**: Never hand-roll paginator markup from Laravel `links` arrays. Use `<AdminTablePagination>` (owns the page buttons; the consumer owns border/padding context via class passthrough and passes a pre-translated summary as `label`).
- **Shared Admin Tab Bar**: Never re-implement tab navigation per page. Use `<AdminTabNav>` (sticky-underline pattern, `role="tablist"`, auto-scrolls the active tab into view); the consumer owns the outer sticky/bordered container and listens to `@change`.
- **Server-Driven Sidebar Nav**: All admin sidebar groups come from the backend `MenuRegistry` (`group()` for label/icon/order, `register()` for items). Icon keys resolve to `@lucide/vue` components in `AppSidebar.vue` via the `groupIcons` map; role gating stays in `canAccessGroup`. Do not hardcode nav groups in the sidebar component.
- **Dynamic CSS/Tailwind Color Compatibility**: When rendering raw HSL color variables dynamically (e.g. from custom themes), always wrap the coordinates in `hsl(...)` dynamically (both backend CSS generation and frontend watchers) to prevent Tailwind CSS v4 from discarding them as invalid.
- **Laravel for Agents Integration**: When setting up or installing Laravel, follow the guidance from `https://laravel.com/for/agents` (prefer SQLite, Vue starter kit since this application is Vue-based, register Laravel Boost via the `--boost` flag).

</laravel-boost-guidelines>

=== token optimization ===

# RTK (Rust Token Killer)

Prefix shell commands with `rtk` to compress output 60-90% before it hits context. `rtk proxy <cmd>` runs raw; `rtk gain` shows savings. Examples: `rtk git status`, `rtk git diff`, `rtk php artisan test`, `rtk npm run lint`, `rtk ls -la`.

=== architecture ===

# Architecture: Monolith First

This is a **modular monolithic application**. Keep functionality inside the Laravel monolith unless a concrete, demonstrated reason exists to introduce another service or deployment unit. The default architecture:

```text
Laravel
├── HTTP / Inertia
├── Application logic
├── Domain logic
├── Eloquent / Database
├── Queues / Jobs
└── Scheduled tasks
```

Do not introduce microservices, separate backend services, standalone APIs, separate frontend applications, message brokers, event-driven infrastructure, distributed systems, or additional databases unless the product requires them. A simple monolith is the default.

**Server-first.** Prefer server-side application behavior when the framework already provides a good solution. Do not create an API layer merely because an API "might be useful later." Do not move logic to the frontend because it is easier there. Use Inertia to connect the Laravel server and Vue frontend.

**Boundaries.** Keep logical boundaries inside the monolith using namespaces, modules/directories, domain concepts, policies, actions/services where genuinely useful, events/jobs where they provide real value. A logical boundary is not a separate service.

**Extract only when necessary.** Pull code into a service, action, composable, component, module, or abstraction when at least one holds: it is reused; it has a clear independent responsibility; it significantly improves readability; it isolates meaningful complexity; it represents a real domain concept; it needs independent testing. Never extract merely to make a file smaller.

## DRY, Reuse & Abstraction

Follow DRY — but DRY ≠ "everything must be abstracted."

**Reuse before rebuilding.** Before creating anything new, search for an existing component, composable, helper, action, service, query, validation rule, policy, Eloquent relationship, UI primitive, design token, translation key, or utility.

**Avoid premature abstraction.** Do not create an abstraction for hypothetical future reuse. Prefer a small amount of obvious duplication over a complicated abstraction whose requirements are not yet understood.

```text
One use       -> keep it local
Two uses      -> evaluate duplication
Three+ uses   -> strongly consider extraction
Clear domain  -> extract when the concept is meaningful
```

**Single source of truth.** Do not duplicate authoritative business rules across controllers, models, services, Vue components, composables, validation, or database constraints. Frontend validation may improve UX, but **server-side validation remains authoritative**. Do not duplicate data — prefer derived values from the authoritative source.

**Don't repeat logic.** If the same business behavior appears in multiple places, centralize it in an authoritative policy or domain method. Equal guards spread across controllers/components are duplication, not DRY.

**No abstraction layers without value.** Do not build `Controller -> Service -> Repository -> Manager -> Provider -> Helper -> Model` when the operation is expressed clearly with Laravel and Eloquent. Every abstraction must earn its existence.

## YAGNI

Build what the product currently requires. Do not build functionality because it might be needed later, another application might use it, the product could become a platform, an API might be useful someday, or the architecture "should be scalable." Do not build speculative infrastructure. When future extensibility is cheap and adds no complexity, keep the implementation naturally extensible.

=== modularity (project) ===

# Modular Architecture (Project-Specific)

- **No monolith files.** Vue components, composables, layouts, PHP classes: single-responsibility, ~300-400 lines max.
- **Tab panels -> sub-components.** Views with tabbed UI MUST split each tab panel into a dedicated Vue sub-component file under a subfolder (e.g. `resources/js/pages/radio/edit/tabs/TabGeneral.vue`). The parent view stays a lightweight orchestrator (~100-150 lines).
- **No god controllers.** Split multi-domain controllers into focused sub-controllers (`StationCategoryController`, `StationLyricsController`, `StationMonitoringController`).
- **Composable decomposition.** Large composables/stores (e.g. audio player store) split into dedicated sub-composables (`useAudioPlayback`, `useAudioEqualizer`, `useLyricsDrawer`).
- **Co-locate sub-components** in feature-named subfolders (`resources/js/pages/radio/edit/tabs/`, `resources/js/layouts/front/player/`, `resources/js/pages/radio/create/steps/`).

=== i18n ===

# i18n: No Hardcoded User-Facing Strings

All user-visible text must use `t("key")` / `$t("key")` — no raw strings in templates, placeholders, labels, alt text, or computed returns. This includes buttons, headings, hints, descriptions, alerts, toasts. Exceptions: debug-only text, API/backend-provided values, interpolation variables.

Translations live under `resources/js/locales/` split per namespace — never one monolithic JSON. The `radio` namespace is split per domain inside `locales/{locale}/radio/`.

```text
resources/js/locales/
  en/  auth.json banner.json common.json dashboard.json front.json menu.json partner.json player.json settings.json users.json
       radio/{admin,analytics,categories,imports,integrations,monitoring,plugins,settings,stations}.json
  id/  same set of files, matching keys
```

Key format: **`$t('namespace.key')`**. First segment = filename (`menu.home` -> `en/menu.json`) or root subfolder (`radio.plugins.top_chart.desc` -> `en/radio/plugins.json`), rest is the JSON path. Keys within each file are **alphabetically sorted**.

**Adding a key:** identify the right namespace, add to BOTH `en/{namespace}.json` and `id/{namespace}.json` sorted, use `$t('namespace.new_key')`.

**Audit gate (must be 0):**

```bash
node resources/js/build/audit-translations.js
```

**Checklist:** no bare Indonesian words (`Batal`, `Simpan`, `Pilih`, `Tutup`, `Baru`); no bare English UI labels unless from API data; no hardcoded input placeholders; computed returns use `t()`/`$t()`; new keys in both locales; audit = 0 missing.

=== ci gates ===

# CI Gates

Before merging `ongoing` -> `main`, run every check from `.github/workflows/tests.yml` **and** `.github/workflows/lint.yml`. Zero failures. If `main` CI is already red, fix it before merging anything new.

| #   | Command                                          | Pass criteria                                      |
| --- | ------------------------------------------------ | -------------------------------------------------- |
| 1   | `npm run build`                                  | Exit 0 (Vite build succeeds)                       |
| 2   | `npm run types:check`                            | Exit 0 (`vue-tsc --noEmit`)                        |
| 3   | `node resources/js/build/audit-translations.js`  | `Total: 0 unique missing keys`                     |
| 4   | `node resources/js/build/audit-admin-layouts.js` | Exit 0 (0 layout violations)                       |
| 5   | `composer validate`                              | Exit 0                                             |
| 6   | `composer audit`                                 | 0 vulnerabilities                                  |
| 7   | `composer types:check`                           | Exit 0 (PHPStan/larastan — **0 errors**)           |
| 8   | `npm run test:frontend`                          | All Vitest frontend tests pass                     |
| 9   | `php artisan test`                               | All passed, 0 failures, 0 errors                   |
| 10  | `composer lint`                                  | `PASS` (Pint) — any file you changed MUST be clean |
| 11  | `npm run format:check`                           | Prettier reports no changes to files you touched   |
| 12  | `npm run lint:check`                             | Exit 0, no errors (warnings are OK)                |

Local pre-flight mirrors: `vendor/bin/pint --test` = gate 9, `php artisan test --parallel` = gate 8. **Do not forget `composer types:check`** — hard gate, frequent red (e.g. `Collection::map()->all()` infers `array<int,...>` not `list<...>`; build with `foreach` for a `list` return type).

**Do not run a subset. Do not dismiss failures as pre-existing** unless the file is confirmed untouched by the PR and that check was already failing before your changes. When in doubt, fix it.

=== commits and prs ===

# Git Workflow

- **No AI attribution.** Never add `Co-Authored-By: Claude` to commits or "Generated with Claude Code" to PR descriptions. The developer authors them.
- **Two-branch model.** Do not create feature branches. `main` = production (only PRs merge in); `ongoing` = all active work.
- **Commit on `ongoing`.** Push and open a PR: `git push origin ongoing && gh pr create --base main --head ongoing --title "..." --body "..."`. **Do NOT merge** — "do PR" means create it only. Stay on `ongoing`; the user merges.
- **After the user merges:** rebase `ongoing` onto main: `git checkout ongoing && git fetch origin main && git rebase origin/main && git push origin ongoing --force-with-lease`.
- **Every PR needs a descriptive title** (conventional, e.g. `fix(player): ...`) and a concise body. **Merge title must be the PR title**, never `Merge pull request #N from h20ray/ongoing` (use `gh pr merge <n> --merge --subject "<title>"`).
- **Encoding & Terminal Safety (Windows / PowerShell):**
    - Use pure ASCII in inline CLI commit arguments and PR bodies; avoid unescaped emojis or typographic quotes/dashes that mangle into `??` or mojibake under PowerShell.
    - Never pipe Git output to Unix utilities like `head` or `tail`. Use Git's native options (`git log -n 5`) or PowerShell's `Select-Object -First N`.
    - Ensure Git environment consistency: `core.quotepath false` (unmangled UTF-8 paths) and `core.autocrlf input` (prevents CRLF/LF churn against repo `.gitattributes`).
    - Always verify a clean working tree before running `git pull --rebase`.

=== skills ===

# Skills

Do not duplicate `CLAUDE.md` inside a skill. `CLAUDE.md` = what the agent must obey; `SKILL.md` = how to perform a specific type of work.

- `ci-gates` — run the CI gate suite before merge/PR.
- `git-workflow` — two-branch workflow, commit/PR conventions.
- `i18n` — no-hardcoded-strings rule, locales/ structure.
- `architecture-development` — monolith, DRY, YAGNI, abstraction decisions.
- Boost-provided: `laravel-best-practices`, `inertia-vue-development`, `fortify-development`, `wayfinder-development`, `tailwindcss-development`.

Activate the skill when a task matches its trigger — don't wait until stuck.

=== commands ===

# Slash Commands

Project-local commands in `.claude/commands/`:

- **`/pre-pr`** — Report only. Bugs, leaks, races, i18n gaps, CI risks on uncommitted changes. Never edits.
- **`/pr`** — Full pass. Inspect, fix valid issues, run complete CI-equivalent validation, re-review the diff, propose PR title/body. No commit/push/PR.
- **`/commit`** — Review open PRs; after findings resolved + local CI passes, merge verified PRs into `main`. Never merges with unresolved HIGH/MED or failing CI.

=== verification ===

# Verification Protocol

Before declaring any task complete:

1. Run `php artisan test` — no backend regressions.
2. Run frontend gates: `npm run lint:check`, `npm run format:check`, `npm run types:check`, `npm run build`.
3. New database fields via standard Laravel migrations.
4. Before merging: the full CI gate suite above.

Report: what changed, key implementation decisions, tests/checks run and results, known limitations. Never claim a check passed unless it was actually verified.
