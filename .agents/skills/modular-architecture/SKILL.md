---
name: modular-architecture
description: Create or refactor this repository's modules and prevent monoliths. Activate for modules/* architecture, module.json manifests, module service providers, module routes or migrations, cross-module dependencies, module menus/config/tests, extracting oversized controllers/services/components, or deciding whether code belongs in Core, Banner, Profile, Ptcg, Radio, Reward, XPet, or the app shell.
---

# Modular Architecture

Use the repository's existing lightweight module system. It is custom manifest discovery built on Laravel service providers, not an installed module-management package.

## Inspect Before Changing

Read the affected module and its nearest sibling implementation before editing. For module wiring, inspect:

- `modules/{ModuleName}/module.json`
- `modules/{ModuleName}/Providers/{ModuleName}ServiceProvider.php`
- relevant `modules/{ModuleName}/Routes/*.php`, `Database/Migrations/*.php`, and `Config/*.php`
- `modules/Core/Providers/CoreServiceProvider.php`
- `bootstrap/providers.php`
- `composer.json`
- `modules/Core/Services/MenuRegistry.php` when adding admin navigation
- matching tests under `tests/Feature/{ModuleName}/` or `tests/Unit/Core/`

Do not introduce a second discovery mechanism, per-module Composer package, or unsupported lifecycle API.

## Repository Shape

Backend module code lives under `modules/`:

```text
modules/
├── Core/
│   ├── Providers/CoreServiceProvider.php
│   ├── Services/MenuRegistry.php
│   └── module.json
├── Banner/
│   ├── Config/banner.php
│   ├── Database/Migrations/
│   ├── Http/
│   ├── Models/
│   ├── Providers/BannerServiceProvider.php
│   ├── Routes/{web,api}.php
│   └── module.json
├── Radio/
│   ├── Actions, Console, Contracts, DTO, Events, Http, Jobs, Models,
│   │   Notifications, Services
│   ├── Config/radio.php
│   ├── Database/Migrations/
│   ├── Providers/RadioServiceProvider.php
│   ├── Routes/{web,front,partner,api}.php
│   └── module.json
├── Reward/
│   ├── Config/xlocal_reward.php
│   ├── Database/Migrations/
│   ├── Exceptions/, Http, Models, Services
│   ├── Providers/RewardServiceProvider.php
│   ├── Routes/{web,api}.php
│   └── module.json
├── Profile/
│   ├── Database/Migrations/          (xlocal_user_profiles)
│   ├── Http/, Models/XLocalUserProfile.php
│   ├── Services/ (XLocalProfileAggregatorService, XLocalUsernameService,
│   │              XLocalAvatarStorageService)
│   ├── Providers/ProfileServiceProvider.php
│   ├── Routes/web.php
│   └── module.json
├── Ptcg/
│   ├── Config/xlocal-ptcg.php        (config key `xlocal-ptcg`)
│   ├── Contracts/, Console/, Exceptions/, Resources/dataset/
│   ├── Database/Migrations/          (cards, expansions, packs, user_cards, user_pack_stats)
│   ├── Http/, Models/, Services/PackOpeningService.php
│   ├── Providers/PtcgServiceProvider.php
│   ├── Routes/web.php                (ptcg.binder, ptcg.packs.*, ptcg.currency.claim-daily)
│   └── module.json                   (dependencies: Reward)
└── XPet/
    ├── Config/xpet.php               (e.g. daily_listening_reward_coins: 25)
    ├── Database/Migrations/          (xpets, xpet_items)
    ├── Http/, Models/, Services/ (XPetService, Gacha, Growth, Item, Quest, Admin)
    ├── Providers/XPetServiceProvider.php
    ├── Routes/{web,api}.php
    └── module.json                   (dependencies: Core, Reward)
```

Vue pages are not colocated in PHP modules. Keep them in `resources/js/pages/{lowercase-module}/` and split feature subcomponents into domain subfolders instead of growing page monoliths. Module tests remain in the central `tests/Feature/{ModuleName}/` and `tests/Unit/{ModuleName}/` trees.

## Namespace and Autoload Contract

The root `composer.json` maps `Modules\\` to `modules/` with PSR-4. Therefore:

- `modules/Reward/Services/Foo.php` uses `Modules\Reward\Services`.
- Directory and namespace casing must match the existing TitleCase module names.
- Do not add a module-local `composer.json`; none of the current modules has one.
- Run `composer dump-autoload` when introducing or moving module classes if autoload verification is needed.

## Manifest and Bootstrap Contract

Every module root contains `module.json` with the observed shape:

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A concise module description.",
    "providers": ["Modules\\Example\\Providers\\ExampleServiceProvider"],
    "dependencies": []
}
```

Treat `name`, `version`, `description`, `providers`, and `dependencies` as manifest metadata. Preserve valid JSON and fully qualified provider class strings.

`bootstrap/providers.php` explicitly registers only application providers and `Modules\Core\Providers\CoreServiceProvider`. Do not add each feature provider there. During `CoreServiceProvider::register()`:

1. `MenuRegistry` is bound as a singleton.
2. `modules/*/module.json` files are discovered with `glob()`.
3. Each manifest's `providers` entries are registered when `class_exists()`.
4. Core skips re-registering itself.
5. unreadable, invalid, or provider-less manifests are skipped; thrown failures are logged as warnings.

The current discovery code does not interpret or enforce `dependencies`, does not disable modules, and does not provide install/uninstall hooks. Do not claim those capabilities. Do not rely on `dependencies` to establish registration order; make bootstrap-critical shared services available from explicitly registered Core.

## Provider Responsibilities

Keep providers as orchestration points rather than domain implementations.

Use `register()` for container and configuration setup:

- merge module config with `mergeConfigFrom(__DIR__.'/../Config/file.php', 'config_key')`
- bind contracts, services, managers, and singletons
- register subordinate providers only where an existing module-specific convention supports it, such as Radio plugin providers

Use `boot()` for framework integration:

- load migrations
- load or group routes
- register gates and commands
- publish config where needed
- register sidebar menu entries

Extract substantial domain behavior into focused actions, services, controllers, jobs, or managers. Do not turn a service provider into a catch-all module implementation.

Radio has an internal plugin convention separate from top-level modules: it scans `modules/Radio/Plugins/*`, derives `Modules\Radio\Plugins\{PluginName}\{PluginName}ServiceProvider`, and gates registration with `radio.plugins.{lowercase-name}`. That directory currently does not exist — zero radio plugins are installed; the scan is guarded by `is_dir`. Do not generalize this into a repository-wide plugin API without explicit work to do so.

## Routes

Routes are owned by each module and loaded by its provider; root `bootstrap/app.php` loads only the application's `routes/web.php` and `routes/console.php`.

Follow the affected module's established split and middleware semantics:

- Banner loads admin `Routes/web.php` with `loadRoutesFrom()` and groups its public `Routes/api.php` under `web`; the API file supplies `api/v1`, throttling, and `api.banner.*` names.
- Radio loads `web.php`, `front.php`, and `partner.php`; its provider groups `api.php` under `api/v1` with `api` and throttling middleware.
- Reward loads `web.php`; its provider groups `api.php` under `api/v1` with `web` and throttling because those endpoints use session-backed `auth`.

Keep prefixes and route-name prefixes explicit in route files or provider groups, matching nearby routes. Preserve route ordering where broad parameters can shadow specific endpoints. In Radio, the `radio/{id}/stream` endpoint is registered before front routes specifically to precede `radio/{country}/{slug}`, and catch-all routes such as lyrics filenames must remain after more specific routes.

Do not assume all `/api` routes belong to the `api` middleware group. Choose `web` versus `api` from the endpoint's actual authentication/session needs and mirror an existing module pattern.

## Migrations and Config

Place module migrations in `modules/{ModuleName}/Database/Migrations/` and load that exact directory from the module provider with `loadMigrationsFrom()`. Use timestamped migration filenames so Laravel can order them alongside application and other module migrations. Keep module-owned tables and later alterations with the owning module; when a migration crosses domains, make the dependency explicit in code review and tests.

Place module defaults in `modules/{ModuleName}/Config/` and merge them during `register()`. Existing keys are:

- Banner: file `banner.php`, key `banner`
- Radio: file `radio.php`, key `radio`
- Reward: file `xlocal_reward.php`, key `xlocal_reward`
- Ptcg: file `xlocal-ptcg.php`, key `xlocal-ptcg`
- XPet: file `xpet.php`, key `xpet`

Core currently has no config or migrations. Do not create either unless the shared foundation genuinely owns the concern.

## Menu Registry

Core owns `MenuRegistry`; feature providers contribute menu entries during `boot()` only after checking that the registry is bound.

```php
if ($this->app->bound(MenuRegistry::class)) {
    $menu = $this->app->make(MenuRegistry::class);

    $menu->register('example', [
        'title' => 'example.items.title',
        'route' => 'admin.example.items.index',
    ], 3);
}
```

Use named routes in registered items. `MenuRegistry::getGroups()` resolves `route` to `url`, preserves item registration order, and sorts groups by explicit numeric order with registration sequence as the stable tiebreaker. Existing explicit groups are Radio `1`, Banner `2`, and Reward `4` (XPet registers items into the existing `reward` group at order 4 via `XPetServiceProvider`); inspect current registrations before selecting a new order. Ptcg and Profile register no menu entries.

Menu titles are translation keys. `HandleInertiaRequests` shares the resolved groups as the `menu` Inertia prop, and `resources/js/components/AppSidebar.vue` translates group and item keys. Adding a new group may also require deliberate sidebar authorization/visibility and locale work; registration alone does not establish access control.

## Boundaries and Dependency Direction

Use this observed dependency direction when placing code:

```text
Core shared foundation
├── Banner  -> Core (MenuRegistry)
├── Radio   -> Core (MenuRegistry)
├── Reward  -> Core (MenuRegistry)
│              Reward -> Radio (RadioStation)
├── Profile -> Core
├── Ptcg    -> Reward (coins via App\Services\Ptcg\RewardTrainerWallet
│             consuming Modules\Reward\Services\XLocalRewardCurrencyService)
└── XPet    -> Core (MenuRegistry), Reward (coins/exp)
               XPet -> Reward menu group (registers items at reward order 4)

App shell -> Core/Radio/Reward at integration points
```

- Keep Core small and domain-neutral: discovery, registries, and genuinely shared helpers only.
- Banner, Radio, Profile, and Ptcg are sibling feature domains; they do not import each other.
- Reward is downstream of Radio because listening sessions belong to `Modules\Radio\Models\RadioStation`; tests reflect this dependency.
- Do not make Radio depend back on Reward or create cycles between sibling domains.
- The Ptcg -> Reward coin bridge lives in the app shell (`app/Services/Ptcg/RewardTrainerWallet.php`, registered in `AppServiceProvider`), not inside either module — keep it there unless deliberately relocating it with review.
- The app shell currently composes module functionality in places such as Inertia shared props, PWA controllers/services, `User`, and the root database seeder. Keep these as narrow integration points; move feature behavior into its owning module.
- A manifest's empty `dependencies` array does not negate a code-level dependency and currently cannot enforce one. When changing cross-module references, inspect imports and migration order and add focused integration coverage.

Prefer contracts or a Core-owned registry only when multiple modules truly need an abstraction. Do not move domain models or services into Core merely to avoid a dependency.

## Prevent Monoliths

Keep each class or component single-purpose and roughly within the repository's 300–400 line ceiling. When a file coordinates multiple domains:

- split controllers by resource or operation
- move workflows into Actions or Services
- split large Vue tab panels into files under a feature subfolder
- split large composables by capability
- leave the parent provider, controller, or page as a lightweight orchestrator

Do not create generic `Manager`, `Helper`, or `Utils` dumping grounds. Place extracted code in the module that owns its data and invariants.

## Validation

Validate the smallest affected surface, then broaden only as needed:

1. Validate every changed `module.json` parses as JSON and its provider class autoloads.
2. Run `rtk composer dump-autoload` after namespace/path changes.
3. Inspect loaded routes with focused commands such as `rtk php artisan route:list --name=admin.reward --except-vendor` or the affected path/name prefix.
4. Run the concrete affected module test directory, for example `rtk php artisan test --compact tests/Feature/Banner`, and Core registry tests with `rtk php artisan test --compact tests/Unit/Core/MenuRegistryTest.php` when relevant.
5. Use `RefreshDatabase` integration tests to prove module migrations load through provider discovery. PHPUnit uses in-memory SQLite and discovers the central `tests/Unit` and `tests/Feature` trees.
6. If PHP files changed, format them with `rtk vendor/bin/pint --dirty --format agent`.
7. For menu or other user-visible frontend changes, run `rtk npm run types:check`, `rtk npm run lint:check`, and `rtk node resources/js/build/audit-translations.js`.
8. When module wiring changes frontend behavior, run the owning focused Vitest file with a concrete path, for example `rtk npm run test:frontend -- resources/js/components/__tests__/NavMain.test.ts`; run `rtk npm run test:frontend` when no narrower set proves the integration.

Add tests for discovery/registration behavior when changing `CoreServiceProvider`; route tests when changing provider route loading or route order; migration-backed feature tests for schema changes; `MenuRegistryTest` coverage for ordering/resolution changes; and module feature tests for cross-module integration.
