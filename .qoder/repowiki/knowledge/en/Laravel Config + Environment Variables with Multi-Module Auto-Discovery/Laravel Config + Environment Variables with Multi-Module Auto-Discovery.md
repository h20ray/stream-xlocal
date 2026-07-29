---
kind: configuration_system
name: Laravel Config + Environment Variables with Multi-Module Auto-Discovery
category: configuration_system
scope:
    - '**'
source_files:
    - config/app.php
    - config/services.php
    - bootstrap/providers.php
    - bootstrap/app.php
    - modules/Core/Providers/CoreServiceProvider.php
    - modules/Banner/Config/banner.php
    - modules/Radio/Config/radio.php
    - .env.example
---

The application uses Laravel's standard configuration system layered over environment variables, extended by a custom multi-module auto-discovery mechanism that loads per-module config files at runtime.

**What system/approach is used**
- Laravel `config/*.php` files as the canonical source of truth for all settings.
- `.env` / `.env.example` for environment-specific overrides via `env()` calls in config files.
- A custom module auto-discovery service provider (`Modules\Core\Providers\CoreServiceProvider`) that scans `modules/*/module.json`, registers each module's `ServiceProvider`, and thereby makes each module's `Config/*.php` available through `config('module.key')`.
- No dedicated feature-flag library; flags are expressed as boolean env-backed values inside module config arrays (e.g. `radio.plugins.*`).

**Key files and packages**
- `config/app.php` — core app name, locale, timezone, encryption key, maintenance driver (all backed by `APP_*` env vars).
- `config/services.php` — third-party credentials (Postmark, Resend, SES, Slack) read from env.
- `bootstrap/providers.php` — explicit registration of `AppServiceProvider`, `FortifyServiceProvider`, and `CoreServiceProvider`.
- `bootstrap/app.php` — middleware pipeline wiring (appearance, Inertia, installation redirect) that reads from both `config()` and the DB-backed `Setting` model.
- `modules/Core/Providers/CoreServiceProvider.php` — discovers `modules/*/module.json`, registers each module's provider, enabling per-module config autoload.
- `modules/Banner/Config/banner.php` — banner limits, autoplay interval, transition style, cache TTL.
- `modules/Radio/Config/radio.php` — default provider, health/metadata intervals, request timeouts, plugin toggles, artwork resolver tuning.
- `.env.example` — complete template of every supported env var (app, DB, session, cache/redis, mail, AWS, VITE_APP_NAME).

**Architecture and conventions**
- Layering: defaults live in PHP config files; production/runtime overrides come exclusively from env vars. Every env-backed value is declared with an `env('VAR', $default)` call inside its config file — never read directly from `$_ENV` or `getenv()`.
- Module isolation: each domain module owns its own `Config/<feature>.php` and exposes it under its own namespace (e.g. `config('banner.max_banners')`, `config('radio.default_provider')`). The Core service provider auto-discovers modules so new features can ship their own config without touching bootstrap.
- Runtime vs static config: purely static knobs (max banners, transition type, artwork spelling variants) stay in module config files. Anything that may change per deployment or tenant goes into env and is wired through `env()` in the relevant config file.
- Feature flags: the Radio module demonstrates the pattern — a `plugins` array whose entries are booleans driven by `RADIO_PLUGIN_*` env vars, allowing individual capabilities to be toggled without code changes.
- Frontend exposure: only `VITE_APP_NAME` is forwarded to the Vue SPA via the Vite build; other settings are injected at request time through the `HandleInertiaRequests` middleware into shared Inertia props (`site_title`, PWA name, etc.), not baked into the frontend bundle.

**Rules developers should follow**
1. Never call `env()` outside config files. All environment-dependent values must be declared in `config/*.php` (or a module's `Config/*.php`) using `env('VAR', $default)` so they participate in Laravel's config caching.
2. Keep defaults in config, overrides in env. Provide sensible defaults in the PHP file; document required env vars in `.env.example` and add them when introducing new settings.
3. Namespace module config under the module name. Place feature config in `modules/<Feature>/Config/<feature>.php` and access it as `config('<feature>.<key>')`; this avoids collisions between modules.
4. Use the `plugins` flag pattern for optional capabilities. Add a boolean entry in the module's config array and gate the corresponding code behind `config('radio.plugins.<name>', true)`.
5. Do not hardcode secrets in config files. Credentials belong in env (see `services.php` and `.env.example`); if a secret must be computed at boot, do it in a service provider, not in a plain config return.
6. Expose settings to the frontend via Inertia props, not env. Use `HandleInertiaRequests` to merge `config()` values and DB-backed `Setting` records into shared data; avoid baking runtime values into the Vite build except for truly static tokens like `VITE_APP_NAME`.