---
name: radio-development
description: "Develop and review this project's radio CMS and streaming domain. Activate for station CRUD, provider integrations (AzuraCast, Icecast, Shoutcast, Revma, RadioJar, or manual), discovery, metadata, stream proxying, listeners, health monitoring, lyrics, artwork, song requests, analytics, imports, sanitization, harvesting, radio plugins, or files under modules/Radio, resources/js/pages/radio, resources/js/locales/*/radio, and tests/Feature/Radio."
---

# Radio Development

Use this skill for changes to the repository's Radio module and its Vue administration or public playback experiences.

## Coordinate Other Skills

Activate the relevant companion skills rather than duplicating their rules:

- `laravel-best-practices` for all PHP and Laravel work.
- `inertia-vue-development` for Vue/Inertia pages and forms.
- `wayfinder-development` whenever frontend code calls a backend route.
- `i18n` whenever user-visible text is added or changed.
- `tailwindcss-development` for component styling and layouts.

## Domain Map

Inspect the affected area before editing:

| Concern | Primary location |
| --- | --- |
| Module bootstrap, bindings, gates, menus | `modules/Radio/Providers/RadioServiceProvider.php` |
| Provider abstraction and drivers | `modules/Radio/Contracts/ProviderContract.php`, `modules/Radio/Services/ProviderManager.php`, `modules/Radio/Providers/` |
| Station use cases | `modules/Radio/Actions/`, `modules/Radio/Services/StationService.php` |
| Admin HTTP layer | `modules/Radio/Http/Controllers/Admin/`, `modules/Radio/Http/Requests/Admin/` |
| Public HTTP layer | `modules/Radio/Http/Controllers/Front/`, `modules/Radio/Http/Controllers/PublicApiController.php` |
| Web and API routes | `modules/Radio/Routes/` |
| Metadata, artwork, lyrics, health, analytics | `modules/Radio/Services/`, `modules/Radio/Jobs/`, `modules/Radio/Console/` |
| Persistence | `modules/Radio/Models/`, `modules/Radio/Database/Migrations/` |
| Radio Vue UI | `resources/js/pages/radio/` |
| Radio translations | `resources/js/locales/en/radio/`, `resources/js/locales/id/radio/` |
| Feature coverage | `tests/Feature/Radio/` |

Read sibling implementations and their tests before introducing a new pattern.

## Architecture Rules

- Keep radio backend code in the `Modules\Radio` namespace and under `modules/Radio`; do not move domain behavior into the base `app/` tree.
- Keep controllers focused on HTTP concerns. Put discrete use cases in `Actions`, reusable domain behavior in `Services`, transport data in typed `DTO` classes, and integration boundaries in `Contracts`.
- Preserve the established station mutation flow: Form Request validation, focused controller, action/service, model persistence, then the appropriate domain event.
- Emit the existing station and metadata events when their corresponding state changes. Check `modules/Radio/Events/` before creating a new event.
- Use focused controllers such as category, lyrics, monitoring, analytics, discovery, or import/export controllers. Do not expand a controller across multiple radio domains.
- Keep module migrations in `modules/Radio/Database/Migrations` and radio tables prefixed with `radio_` unless an established table intentionally differs.
- Use named routes. Preserve the route ordering constraints documented in `RadioServiceProvider` and `modules/Radio/Routes/`; broad country/slug and filename catch-all routes must not shadow specific endpoints.
- Public mutation and proxy endpoints must retain appropriate throttling. Do not weaken authentication, `radio-manager` middleware, gates, or per-station authorization.

## Station Providers

When adding or changing a provider:

1. Implement every method in `ProviderContract` and return the existing `DiscoveryResult`, `MetadataInfo`, `HealthInfo`, and `ListenersInfo` DTOs.
2. Add the driver under `modules/Radio/Providers/{ProviderName}/` and register its factory method in `ProviderManager`.
3. Add the provider value to station request validation and every frontend provider option that uses the allow-list.
4. Normalize URLs and identifiers consistently. Treat remote payloads as untrusted and guard malformed or missing fields.
5. Set finite connect and request timeouts. Use Laravel's HTTP client so tests can use `Http::fake()` and `Http::assertSent()`.
6. Degrade safely when remote metadata is unavailable. Do not let a provider outage break station pages or monitoring batches.
7. Cache high-frequency metadata calls using provider-specific keys and a bounded TTL where appropriate.
8. Never perform live network calls in tests. Cover discovery, validation, metadata parsing, listeners, health, malformed payloads, and upstream failures with fakes.

## Metadata and Streaming Invariants

- Preserve content classification: advertisements, sweepers, and cue codes belong in song history but must not create canonical music tracks or variants.
- Route metadata changes through the existing metadata pipeline so sanitization, classification, artwork resolution, canonical tracks, variants, history, analytics, and events remain consistent.
- Avoid duplicate history or analytics records when the current track has not changed; inspect the existing cache and deduplication behavior first.
- Treat artist/title strings as external input. Normalize encoding and whitespace before classification or persistence, while preserving intentional display data.
- Do not expose unrestricted server-side fetching. Audit each stream, artwork, lyrics, provider, and proxy path independently; do not assume sibling code already provides SSRF protection. Require reviewed HTTP(S) schemes and ports, resolve and reject loopback/private/link-local/reserved destinations, revalidate or disable redirects, enforce connect/request timeouts and response-size/content-type limits, and add tests proving blocked targets never receive a request.
- Keep SSE and long-lived streaming responses free from accidental buffering or eager full-body reads.
- Preserve station capability flags (`supports_metadata`, `supports_history`, `supports_listeners`, `supports_artwork`, and `supports_requests`) and use them instead of assuming every provider supports every feature.

## Requests and Multipart Forms

- Use dedicated Form Requests for station writes.
- Normalize top-level and nested string booleans in `prepareForValidation()` before applying Laravel's `boolean` rule because station forms may submit multipart data.
- Keep provider, status, visibility, codec, metadata method, upload, coordinate, and promotion constraints aligned between create, update, and quick-edit requests.
- When adding a station setting, update validation, normalization, model/service persistence, Vue form defaults and types, and tests together.

## Vue Radio UI

- Keep `resources/js/pages/radio/Edit.vue` and wizard/page parents as lightweight orchestrators.
- Put each station edit tab in `resources/js/pages/radio/edit/tabs/` and each creation step in `resources/js/pages/radio/create/steps/`.
- Further split complex tab sections into feature-local subcomponents rather than allowing files to become monolithic.
- Reuse radio components and shared shadcn components before creating new ones.
- Bind checkbox state with `v-model:checked` and a reactive `:key` as required by this project.
- Revoke each `URL.createObjectURL()` used for station image/import previews before replacement and on reset/removal and component unmount.
- Use generated Wayfinder route/controller functions rather than hardcoded admin or API URLs.
- Put all radio UI strings in the matching `radio` locale domain for both English and Indonesian.

## Testing and Validation

Every behavior change requires a focused PHPUnit test. Prefer an existing test file in `tests/Feature/Radio`; create a new PHPUnit feature test only when no existing file owns the behavior.

Use the relevant fakes:

- `Http::fake()` for providers, artwork, lyrics, discovery, and health checks.
- `Storage::fake('public')` for station images, imports, exports, and lyric files.
- `Event::fake()` when asserting radio domain events.
- Factories when available; otherwise follow nearby radio test setup.

Cover the happy path, malformed or unavailable upstream services, authorization or validation failures, and domain-specific edge cases.

Run the narrowest relevant checks first:

```bash
rtk php artisan test --compact tests/Feature/Radio/StationManagementTest.php
```

Replace `StationManagementTest.php` with the concrete existing test file that owns the change when it differs.

If PHP changed, format it:

```bash
rtk vendor/bin/pint --dirty --format agent
```

If Vue or translations changed, also run non-mutating lint and the focused frontend test:

```bash
rtk npm run types:check
rtk npm run lint:check
rtk npm run test:frontend -- resources/js/pages/radio/edit/tabs/metadata/__tests__/MetadataStreamConfig.test.ts
rtk node resources/js/build/audit-translations.js
```

Use the concrete test file that owns the changed component or composable; run `rtk npm run test:frontend` when the change crosses multiple radio frontend integrations.

Do not claim provider compatibility from a live manual request; rely on deterministic tests and documented upstream contracts.
