---
name: reward-development
description: "Develop and review this project's Reward and loyalty domain. Activate for listening sessions or heartbeats, points/XP/coins awards, reward ledger events, balances, levels, streaks, anti-abuse limits, coin wallet and currency service, reward settings or plugin enablement, Reward admin/session monitoring, the listener Rewards Hub, the Ptcg/XPet coin consumers, or changes under modules/Reward, resources/js/pages/reward, resources/js/pages/front/RewardsHub.vue, resources/js/composables/player/useListeningSession.ts, resources/js/locales/*/reward*.json, and tests/Feature/Reward."
---

# Reward Development

Use this skill for Reward-domain work spanning validated radio listening, points and XP accounting, level progression, listener statistics, administration, and the public rewards experience.

## Coordinate Companion Skills

Activate the relevant companion skills instead of repeating their general rules:

- `modular-architecture` for module boundaries, manifests, providers, or cross-module design.
- `laravel-best-practices` for any Laravel or PHP change.
- `inertia-vue-development` for Inertia pages, forms, polling, and partial reloads.
- `wayfinder-development` whenever frontend code calls Reward backend routes; replace or avoid hardcoded URLs using generated route/controller functions.
- `i18n` whenever user-visible text changes.
- `shadcn-vue-development` for shared UI primitives and their bindings.
- `tailwindcss-development` for Reward UI layout or styling.
- `radio-development` when a change crosses into station playback, the player, or Radio's plugin settings.

## Domain Map and Registration

Inspect the affected implementation and nearby tests before editing.

| Concern                                                  | Primary location                                                                                                      |
| -------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| Module manifest                                          | `modules/Reward/module.json`                                                                                          |
| Bootstrap, config, migrations, routes, gates, admin menu | `modules/Reward/Providers/RewardServiceProvider.php`                                                                  |
| Defaults and anti-abuse limits                           | `modules/Reward/Config/xlocal_reward.php`                                                                             |
| Session validation and lifecycle                         | `modules/Reward/Services/XLocalListeningValidationService.php`                                                        |
| Chunk payout and projections                             | `modules/Reward/Services/XLocalListeningRewardService.php`                                                            |
| Level curve and progression                              | `modules/Reward/Services/XLocalLevelProgressionService.php`                                                           |
| DB-backed runtime settings                               | `modules/Reward/Services/XLocalRewardSettings.php`                                                                    |
| Coin wallet (ledger-backed currency)                     | `modules/Reward/Services/XLocalRewardCurrencyService.php`                                                             |
| Currency/domain exceptions                               | `modules/Reward/Exceptions/` (e.g. `InsufficientCoinsException`)                                                      |
| Models and schema                                        | `modules/Reward/Models/`, `modules/Reward/Database/Migrations/`                                                       |
| Listener and admin HTTP endpoints                        | `modules/Reward/Http/Controllers/`, `modules/Reward/Routes/`                                                          |
| Reward admin UI                                          | `resources/js/pages/reward/admin/`                                                                                    |
| Listener rewards page                                    | `resources/js/pages/front/RewardsHub.vue`                                                                             |
| Player session client                                    | `resources/js/composables/player/useListeningSession.ts`, integrated by `resources/js/composables/useXLocalPlayer.ts` |
| Reward locales                                           | `resources/js/locales/{en,id}/reward.json`, `resources/js/locales/{en,id}/rewards.json`                               |
| Feature coverage                                         | `tests/Feature/Reward/`                                                                                               |

`composer.json` maps `Modules\\` to `modules/`. `bootstrap/providers.php` registers `CoreServiceProvider`, which discovers every `modules/*/module.json` and registers its listed providers. Keep Reward registration in `module.json`; do not manually duplicate it in application providers.

`RewardServiceProvider` merges `xlocal_reward` config, loads module migrations, loads web routes, wraps API routes in `api/v1` with `web` and `throttle:60,1`, defines gates, and contributes translated menu entries through `MenuRegistry`.

## Module and Persistence Boundaries

- Keep Reward behavior under `Modules\Reward` and Reward migrations under `modules/Reward/Database/Migrations`.
- Keep controllers focused on transport, validation, and response shaping. Session validation, payout accounting, and progression belong in the existing focused services.
- Reward depends on `App\Models\User`, `App\Models\Setting`, `Modules\Radio\Models\RadioStation`, and the player's Reward integration. Coordinate cross-domain changes rather than moving Radio or app-shell concerns into Reward.
- Preserve the `xlocal_` table prefix and UUID primary keys for sessions and events.
- `xlocal_user_reward_balances` and `xlocal_user_listening_stats` use `user_id` as their non-incrementing primary key. They are per-user projections, not independent ledgers.
- `User::listeningSessions()` is required by the admin session monitor's `whereHas`, counts, sums, and max timestamp queries.

## Authorization and Request Security

- Listener web and API routes require authentication. Never expose another user's balance, ledger, or sessions: listener queries are scoped to the authenticated user, and session mutations match both session ID and `user_id`.
- Admin routes require `web`, `auth`, and `can:reward.manage`. Controllers also call `Gate::authorize('reward.manage')` as defense in depth. `reward.manage` is Admin/SuperAdmin; `reward.view` includes Editor but is not currently used by Reward routes.
- Keep Reward API endpoints in the `web` middleware stack. They use the session-based `auth` guard; moving them to stateless `api` middleware would make browser session authentication fail.
- Preserve API throttling and CSRF protection. `useListeningSession.ts` reads `<meta name="csrf-token">` and sends `X-CSRF-TOKEN`; `XLocalRewardCsrfMetaTest` protects this integration.
- Treat all timing and accounting fields as server-owned. The start endpoint accepts only a valid `station_id`; heartbeat accepts only an optional non-negative `sequence`. Never trust client-supplied eligible seconds, rewarded seconds, points, XP, levels, timestamps, or user IDs.
- `reward_plugin_enabled` is shared through `HandleInertiaRequests`, toggled from Radio's plugin page, and checked by the session start endpoint. Preserve the current integration when changing plugin behavior, and explicitly test what happens to already-open sessions when disabling it.
- Validate manual adjustments strictly: existing users only, currency limited to `points`, `xp`, or `coins` (`XLocalRewardEvent::CURRENCY_COINS`), nonzero integer amount, and a bounded reason. Keep the acting admin ID and reason in event metadata.

## Coin Currency and Cross-Module Consumers

- Beyond `points` and `xp`, the ledger supports a third currency: **`coins`**. `modules/Reward/Services/XLocalRewardCurrencyService.php` implements a ledger-backed coin wallet — locking balance reads, idempotent credit/spend keyed on the same idempotency discipline, and `InsufficientCoinsException` (in `modules/Reward/Exceptions/`) on overdraft. Route coin changes through this service; never write coin events/balances directly.
- The Ptcg module consumes coins through the app-shell bridge `app/Services/Ptcg/RewardTrainerWallet.php` (registered in `AppServiceProvider`): pack opening spends `config('xlocal-ptcg.pack_cost')` coins, and daily claims credit coins (`ptcg.currency.claim-daily`). The XPet module consumes coins/exp for daily listening rewards (`xpet.php`: `daily_listening_reward_coins`, `daily_listening_reward_exp`).
- When changing coin accounting, update and test both consumers (`tests/Feature/Ptcg/RewardCurrencyServiceTest.php`, `WalletBridgeTest.php`, `DailyClaimTest.php`, and XPet tests) — the ledger invariants above apply to coins identically.

## Listening Session Rules

- Session statuses are `active`, `paused`, `completed`, `expired`, and `invalid`; use model constants rather than new string literals in PHP.
- A user may have only one active reward-eligible session. Starting a new session bulk-completes prior active sessions before creating the replacement.
- Session IDs are UUIDs. A session records station ownership, start/heartbeat/end timestamps, monotonic sequence number, eligible seconds, and rewarded seconds.
- Heartbeat processing must remain transactional and lock the owned session row with `lockForUpdate()` to prevent lost updates under concurrent requests.
- Expire an active session when time since the last heartbeat exceeds the configured expiration. Bound each accepted heartbeat delta by `max_heartbeat_delta_seconds` so a delayed client cannot claim the full gap.
- A provided sequence less than or equal to the stored sequence is a successful no-op. This makes duplicate and out-of-order heartbeats harmless instead of double-crediting time.
- Only active sessions accrue heartbeat time. Pause changes active to paused; stop completes active or paused sessions. Heartbeats against missing, inactive, or expired sessions must not award time.
- Session-count updates currently occur when the service starts a session after completing prior active sessions and when a session stops or expires. If changing lifecycle counting, add explicit projection tests rather than assuming one count per row.
- The browser client has module-level shared state, a 20-second timer, and a generation counter (`sessionRequestId`). Preserve the generation guard so stale asynchronous start/heartbeat responses cannot overwrite a newer station switch, pause, or stop.
- Player integration starts on play/resume, pauses on pause, and stops on stop. Background request failures are intentionally non-fatal to audio playback; terminal 400/404 heartbeat responses stop the timer.

## Reward Accounting Invariants

- Treat `xlocal_reward_events` as the append-only audit source. Do not edit or delete historical events to reconcile a balance; add an explicit compensating event and update projections atomically.
- Preserve the database idempotency key on `(user_id, reference_id, currency)`. Listening payout references use `{session_uuid}:chunk:{zero_based_index}`, with separate points and XP events sharing the reference.
- Award only complete chunks from `eligible_seconds - rewarded_seconds`. Advance `rewarded_seconds` only by awarded whole intervals; incomplete remainder carries forward.
- Payout evaluation must remain transactional. Lock the session row before recomputing unrewarded time and lock the user's balance and stats projections before read-modify-write updates.
- Listening payouts create points and XP ledger rows, advance session rewarded time, update the balance projection, recalculate level from cumulative XP, optionally append a level-up event, and update listening stats in the same transaction.
- Never derive a balance from request data. `points`, `xp`, and `level` are server projections from ledger-producing operations. New projections start at zero points, zero XP, level 1.
- Level progression uses cumulative XP thresholds sorted by level. At the maximum level, progress is `1.0`; otherwise clamp progress to `[0, 1]`.
- Manual debits are allowed in the ledger, but projected points/XP are floored at zero. XP adjustments must recalculate level in either direction. The event amount remains the requested adjustment, so preserve this audit-versus-projection distinction.
- The daily payout ceiling is enforced in whole chunks. Current code derives seconds already paid today from points-denominated listening events and reads `max_daily_eligible_seconds` from config. Changes to rate-zero behavior, timezone/day boundaries, cap persistence, or partial chunks require dedicated tests.
- Listening statistics track paid eligible time, total sessions, unique stations, streak state, and last listened time. Preserve row locking and test streak transitions for first qualification, consecutive day, same day, and broken streak when modifying this logic.

## Runtime Settings

- Defaults live in `modules/Reward/Config/xlocal_reward.php`; admin overrides are string values in the shared `settings` table.
- `XLocalRewardSettings::get($key)` reads `xlocal_reward_{$key}` and falls back to config/default when missing or when the settings table is unavailable.
- Keep controller field names, persisted keys, service lookup keys, and config keys aligned. Actual config keys include `reward_interval_seconds`, `heartbeat_interval_seconds`, `min_streak_qualifying_seconds`, `max_daily_eligible_seconds`, `max_heartbeat_delta_seconds`, `coins_per_chunk`, and `max_daily_listening_coins`; the settings service maps lookup aliases to `xlocal_reward_{key}` (e.g. `interval_seconds` → `xlocal_reward_interval_seconds`). Do not rename only one side of an alias pair.
- Some configured/admin fields are consumed directly from config in current accounting paths. When making a setting live-adjustable, update every reader and add a test proving a DB override changes behavior; do not assume saving the admin form alone affects the engine.
- Level milestones are stored as JSON in `xlocal_reward_levels_json`, sorted by level on read/write, with module config as fallback. Validate the full curve semantics when tightening rules, including uniqueness, ordering, and the level-1 baseline.

## Frontend and i18n Conventions

- Admin Inertia pages are `reward/admin/Settings`, `Levels`, `Ledger`, and `Sessions`; the authenticated listener page is `front/RewardsHub` and polls only `rewards` and `history` every 15 seconds.
- Preserve server prop shapes or update PHP, TypeScript types, partial reload keys, and tests together. The dashboard uses camelCase Inertia props but snake_case JSON fields in `/api/v1/me/rewards`.
- Keep admin pages card-based with `space-y-6 p-6` and top-right primary actions, consistent with this project's dashboard rules. Split growing pages into Reward-local subcomponents before they become monoliths.
- Reward forms that contain files must normalize all multipart string booleans before Laravel's `boolean` rules run: use `prepareForValidation()` in Form Requests, or merge `$request->boolean('field_name')` before inline validation.
- Reward UI primarily uses the `rewards.*` namespace from `resources/js/locales/{en,id}/rewards.json`. The smaller `reward.*` namespace currently contains legacy/admin labels; inspect usage before consolidating or removing it.
- Locale files are auto-loaded by `resources/js/lib/i18n.ts`. Add matching, alphabetically ordered English and Indonesian keys and use interpolation for amounts, durations, user data, and levels.
- Dynamic event labels follow `rewards.hub.activity_<event type>` with a safe fallback. Add translations whenever introducing a new event type intended for display.

## Testing and Fakes

- Put Reward behavior coverage in PHPUnit feature tests under `tests/Feature/Reward/` and use `RefreshDatabase`.
- Use `User::factory()` with explicit `UserRole` values. Follow nearby tests for minimal manual `RadioStation` creation because Reward currently has no dedicated model factories.
- Exercise HTTP flows with `actingAs()`, `postJson()` for listening APIs, and Inertia assertions for admin pages. Cover unauthenticated/unauthorized access, ownership isolation, request validation, and plugin-disabled behavior when relevant.
- For timing tests, control server time or update `last_heartbeat_at` deterministically; never sleep. Resolve services from the container when testing payout logic directly.
- Assert both ledger and projections. For awards, verify points and XP events, unique references/idempotency, `rewarded_seconds`, balance/level, stats, and repeated evaluation as a no-op.
- Reward accounting has no external HTTP dependency, so backend tests should not make network requests. If adding tests for `useListeningSession.ts`, fake `fetch`, CSRF metadata, and timers; cover stale-response generation guards and clear timers after each test.
- Include happy paths and edge cases: duplicate/out-of-order sequence, max heartbeat delta, expiration boundary, concurrent/idempotent payout behavior, incomplete chunks, daily cap, level up/down, negative adjustments clamped at zero, streak boundaries, and single-active-session replacement.

## Validation

Run the narrowest affected Reward tests first:

```bash
rtk php artisan test --compact tests/Feature/Reward/ListeningRewardTest.php
```

Replace `ListeningRewardTest.php` with the concrete Reward test file that owns the behavior when it differs.

If PHP changed, format it:

```bash
rtk vendor/bin/pint --dirty --format agent
```

If Vue/TypeScript changed, run non-mutating checks and the focused frontend test:

```bash
rtk npm run types:check
rtk npm run lint:check
```

Add focused Vitest coverage for changed session-client behavior, then run `rtk npm run test:frontend` with the concrete test path that owns the change; run the full frontend suite when several player/reward integrations change.

If Reward UI text or locale files changed, run:

```bash
rtk node resources/js/build/audit-translations.js
```

Also run focused frontend tests when changing player or navigation integration. Do not claim accounting safety from UI testing alone; prove ledger, projection, authorization, and session invariants with deterministic backend tests.
