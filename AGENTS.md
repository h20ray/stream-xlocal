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

Vue components must have a single root element.
- **shadcn-vue Checkbox Implementation**: Standard `shadcn-vue` components wrap Reka UI (`reka-ui` / `radix-vue`) primitives using `const props = defineProps<CheckboxRootProps & { class?: HTMLAttributes['class'] }>()`, `const emits = defineEmits<CheckboxRootEmits>()`, and `const forwarded = useForwardPropsEmits(delegatedProps, emits)`. In Vue views, bind checkboxes using `v-model:checked="form.some_bool"` (or `:checked="form.some_bool"`).
- **V-Model Binding & Reactive Keys**: When binding checkboxes in Vue templates (`v-model:checked`, `v-model`, or `:checked`), ALWAYS append a reactive `:key` prop (e.g. `:key="form.supports_listeners ? 'enabled' : 'disabled'"`) to ensure Vue's virtual DOM reconciliation re-mounts and updates the component instance when Inertia props, async state, or form values update.
- **Multipart/Form-Data Request Normalization**: Inertia forms containing file properties (even when null) submit as `multipart/form-data`, which stringifies JS booleans to `"true"` and `"false"`. Laravel request classes (`FormRequest`) MUST convert string booleans in `prepareForValidation()` using `$this->boolean('field_name')` so Laravel's `'boolean'` validation rule passes cleanly.

=== layout consistency and shadcn rules ===

# Design, Layout & shadcn/ui Guidelines

- **Consistent Left-Alignment**: Never use `max-w-5xl mx-auto` or other centering wrapper classes on administrative or setting dashboard views. Standardize the outer layout wrapper using `class="space-y-6 p-6"` to keep all sections aligned with `/admin/radio/settings` and `/admin/radio/plugins`.
- **Card-Based Form Fields**: Group all form items into dedicated, responsive Cards (`<Card>`, `<CardHeader>`, `<CardTitle>`, `<CardContent>`) rather than placing inputs in unstructured divs or long lists.
- **Top-Right Unified Actions**: Save/Submit and Restore buttons should reside in the top-right header area, adjacent to titles and page descriptions, avoiding floating or bottom-docked save configurations.
- **Dynamic CSS/Tailwind Color Compatibility**: When rendering raw HSL color variables dynamically (e.g. from custom themes), always wrap the coordinates in `hsl(...)` dynamically (both backend CSS generation and frontend watchers) to prevent Tailwind CSS v4 from discarding them as invalid.
- **Laravel for Agents Integration**: When setting up or installing Laravel, follow the guidance from `https://laravel.com/for/agents` (prefer SQLite, Vue starter kit since this application is Vue-based, register Laravel Boost via the `--boost` flag).

</laravel-boost-guidelines>

=== token optimization ===

# Token Optimization: RTK (Rust Token Killer)

Always prefix shell commands with `rtk` to compress and filter output before it reaches the LLM context. This minimizes token consumption by 60-90% on common CLI operations.

Examples:
- `rtk git status`
- `rtk git diff`
- `rtk php artisan test`
- `rtk npm run lint`
- `rtk ls -la`

Meta Commands:
- `rtk gain` — Show token savings.
- `rtk gain --history` — Command history with savings.
- `rtk discover` — Find missed RTK opportunities.
- `rtk proxy <cmd>` — Run raw (no filtering, for debugging).

=== modularity rules ===

# Modular Architecture & Anti-Monolith Guidelines

- **No Monolithic Files**: Never create or allow single-file monoliths. Vue components, composables, layouts, and PHP classes should be modular and single-responsibility (~300-400 lines max).
- **Tab Panel Componentization**: Views with tabbed UI (such as station editing or dashboard settings) MUST split each tab panel into a dedicated Vue sub-component file under a subfolder (e.g. `resources/js/pages/radio/edit/tabs/TabGeneral.vue`). The parent view must remain a lightweight orchestrator (~100-150 lines).
- **Single-Domain Controllers**: Avoid "God Controllers". Split multi-domain controllers into focused sub-controllers (e.g., `StationCategoryController`, `StationLyricsController`, `StationMonitoringController`).
- **Composable Decomposition**: Large composables/stores (e.g., audio player store) must be split into dedicated sub-composables (`useAudioPlayback`, `useAudioEqualizer`, `useLyricsDrawer`).
- **Modular Component Directory Structure**: Co-locate sub-components in subfolders named after the feature (e.g., `resources/js/pages/radio/edit/tabs/`, `resources/js/layouts/front/player/`, `resources/js/pages/radio/create/steps/`).

=== ci gates ===

# CI Gates

Before merging `ongoing` → `main`, run every check from `.github/workflows/tests.yml` and confirm zero failures. The CI on `main` must be green — if it's already red from a prior merge, fix it before merging anything new.

| # | Command | Pass criteria |
|---|---|---|
| 1 | `npm run lint` | Exit 0, no errors (warnings are OK) |
| 2 | `php artisan test --parallel` | All passed, 0 failures, 0 errors |
| 3 | `vendor/bin/pint --test` | `PASS` — pre-existing issues in files NOT touched by the PR are non-blocking, but any file you changed MUST be clean |
| 4 | `node resources/js/build/audit-translations.js` | `Total: 0 unique missing keys` |
| 5 | `composer validate` | Exit 0 |
| 6 | `composer audit` | 0 vulnerabilities |
| 7 | `npm run types:check` | Exit 0 (Vue TypeScript check) |
| 8 | `vendor/bin/phpstan analyse` (or `composer types:check`) | Exit 0 (PHPStan / Larastan PHP type analysis) |

**Strong requirement:** Do not run a subset. Do not dismiss failures as pre-existing unless the file is confirmed untouched by the PR and the CI was already failing on that exact check before your changes. When in doubt, fix it.

=== commits and prs ===

# Commits and PRs: No Claude Attribution

- Never add `Co-Authored-By: Claude` or similar AI attribution to commit messages.
- Never add "Generated with Claude Code" or similar watermarks to PR descriptions.
- Commits and PRs are authored by the developer — attribution lines pollute the git log.

## Branch Strategy: Single Working Branch

This repo uses a two-branch model. Do not create feature branches for new work.

| Branch | Purpose |
|---|---|
| `main` | Production. Only merge PRs into it. |
| `ongoing` | All active work. Every PR originates from this branch. |

**Workflow:**
1. Commit all work on `ongoing`.
2. Push `ongoing` and open a PR against `main`:
   ```bash
   git push origin ongoing && gh pr create --base main --head ongoing --title "..." --body "..."
   ```
3. **Do NOT merge the PR.** "Do PR" / "open a PR" means create the pull request only. Stay on `ongoing`. The user merges when ready.
4. After the PR is merged (by the user), rebase `ongoing` onto the updated `main`:
   ```bash
   git checkout ongoing && git fetch origin main && git rebase origin/main && git push origin ongoing --force-with-lease
   ```
5. Continue working on `ongoing` for the next PR.

**Never** create additional feature branches. **Never** open a PR from any branch other than `ongoing`. **Never** merge a PR unless explicitly asked — "do PR" means open it, not merge it.

=== i18n ===

# i18n: No Hardcoded User-Facing Strings

All user-visible text must use `t("key")` or `$t("key")` — no raw strings in templates, placeholders, labels, alt text, or computed returns. This includes button labels, headings, hints, descriptions, alerts, and toasts. The only exceptions are: debug-only text, values that come from the API/backend (product names, branch names, user-entered data), and interpolation variables.

## File Structure (Namespaced, Two Locales)

Translations are split into per-namespace files under `resources/js/locales/` — **never** a single monolithic JSON. The `radio` namespace is split into per-domain files inside `locales/{locale}/radio/` and merged back under `messages[locale].radio`.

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
    settings.json
    users.json
  id/                   ← Indonesian
    auth.json           ← same set of files, matching keys
```

Key format: **`$t('namespace.key')`**. The first segment before `.` is either the filename (`{namespace}.json`) or root subfolder (`radio/{domain}.json` -> `radio.{domain}.*`), the rest is the JSON path. Examples:

| `$t()` call | File resolved | JSON path |
|---|---|---|
| `$t('menu.home')` | `en/menu.json` | `.home` |
| `$t('front.chart.title')` | `en/front.json` | `.chart.title` |
| `$t('radio.plugins.top_chart.desc')` | `en/radio/plugins.json` | `.top_chart.desc` |

## Adding a New Key

1. Identify the correct namespace file (e.g., `front.json` for public-facing site text, `radio/stations.json` for radio stations in admin CMS, `common.json` for shared labels/actions, `menu.json` for navigation).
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

- No bare Indonesian words in templates (`Batal`, `Simpan`, `Pilih`, `Tutup`, `Baru`, etc.)
- No bare English UI labels in templates (`Manage Stock`, `Save`, `Search`, etc.) unless they come from API data
- No hardcoded placeholder strings on inputs
- Computed properties that return display text use `this.$t()`
- New `t()` / `$t()` keys exist in both `en/` and `id/` namespace files
- `audit-translations.js` reports **0 missing keys**
