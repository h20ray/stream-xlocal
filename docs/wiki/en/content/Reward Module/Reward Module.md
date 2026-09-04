# Reward Module

<cite>
**Referenced Files in This Document**
- [module.json](file://modules/Reward/module.json)
- [xlocal_reward.php](file://modules/Reward/Config/xlocal_reward.php)
- [RewardServiceProvider.php](file://modules/Reward/Providers/RewardServiceProvider.php)
- [XLocalListeningSession.php](file://modules/Reward/Models/XLocalListeningSession.php)
- [XLocalRewardEvent.php](file://modules/Reward/Models/XLocalRewardEvent.php)
- [XLocalUserRewardBalance.php](file://modules/Reward/Models/XLocalUserRewardBalance.php)
- [XLocalUserListeningStat.php](file://modules/Reward/Models/XLocalUserListeningStat.php)
- [XLocalListeningValidationService.php](file://modules/Reward/Services/XLocalListeningValidationService.php)
- [XLocalListeningRewardService.php](file://modules/Reward/Services/XLocalListeningRewardService.php)
- [XLocalLevelProgressionService.php](file://modules/Reward/Services/XLocalLevelProgressionService.php)
- [XLocalRewardCurrencyService.php](file://modules/Reward/Services/XLocalRewardCurrencyService.php)
- [XLocalRewardSettings.php](file://modules/Reward/Services/XLocalRewardSettings.php)
- [XLocalListeningSessionController.php](file://modules/Reward/Http/Controllers/XLocalListeningSessionController.php)
- [RewardTrainerWallet.php](file://app/Services/Ptcg/RewardTrainerWallet.php)
- [useListeningSession.ts](file://resources/js/composables/player/useListeningSession.ts)
- [RewardsHub.vue](file://resources/js/pages/front/RewardsHub.vue)
- [RewardTest.php](file://tests/Feature/Reward/ListeningRewardTest.php)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Architecture Overview](#architecture-overview)
4. [Listening Session Engine](#listening-session-engine)
5. [Ledger, Balances and Coins](#ledger-balances-and-coins)
6. [Levels and Streaks](#levels-and-streaks)
7. [Administration and Frontend](#administration-and-frontend)
8. [Cross-Module Consumers](#cross-module-consumers)

## Introduction
The Reward module converts validated radio listening into a loyalty economy: points and XP payouts from listening sessions, a levels/streaks progression system, and a ledger-backed **coins** currency consumed by the Ptcg and XPet modules. It runs on validated server-side session heartbeats with anti-abuse limits, never trusting client-supplied timing.

## Project Structure
```mermaid
graph TB
subgraph "Module"
Cfg["Config<br/>xlocal_reward.php"]
Prov["Provider<br/>RewardServiceProvider.php"]
Val["Service<br/>XLocalListeningValidationService"]
Pay["Service<br/>XLocalListeningRewardService"]
Lvl["Service<br/>XLocalLevelProgressionService"]
Cur["Service<br/>XLocalRewardCurrencyService"]
Set["Service<br/>XLocalRewardSettings"]
Exc["Exceptions<br/>InsufficientCoinsException"]
Sess["Model<br/>XLocalListeningSession"]
Evt["Model<br/>XLocalRewardEvent"]
Bal["Model<br/>XLocalUserRewardBalance"]
Stat["Model<br/>XLocalUserListeningStat"]
end
subgraph "Frontend"
Hub["RewardsHub.vue"]
Player["useListeningSession.ts"]
Admin["reward/admin pages"]
end
Prov --> Cfg
Prov --> Sess
Player --> Sess
Pay --> Evt
Pay --> Bal
Cur --> Evt
Cur --> Exc
Hub --> Stat
```

**Diagram sources**
- [xlocal_reward.php](file://modules/Reward/Config/xlocal_reward.php)
- [RewardServiceProvider.php](file://modules/Reward/Providers/RewardServiceProvider.php)
- [useListeningSession.ts](file://resources/js/composables/player/useListeningSession.ts)
- [RewardsHub.vue](file://resources/js/pages/front/RewardsHub.vue)

`RewardServiceProvider` merges the `xlocal_reward` config, loads module migrations and web routes, wraps API routes in `api/v1` with the `web` middleware stack (session-based auth) plus `throttle:60,1`, defines gates (`reward.manage`, `reward.view`), and contributes menu entries via `MenuRegistry`.

## Listening Session Engine
- Sessions are UUID-keyed rows in `xlocal_listening_sessions` with statuses `active`, `paused`, `completed`, `expired`, and `invalid` (model constants).
- The browser client (`resources/js/composables/player/useListeningSession.ts`) sends heartbeats every 20 seconds with a monotonic sequence number and a generation counter (`sessionRequestId`) so stale responses cannot overwrite a newer station switch.
- `XLocalListeningValidationService` owns lifecycle rules: one active session per user (new sessions bulk-complete prior actives), heartbeat deltas bounded by `max_heartbeat_delta_seconds`, out-of-order/duplicate sequences are no-ops, and sessions expire after a heartbeat gap.
- Only a user-supplied `station_id` (start) and optional `sequence` (heartbeat) are accepted; eligible seconds, points, XP, levels, and timestamps are server-owned.
- `reward_plugin_enabled` is shared via `HandleInertiaRequests` (toggled from Radio's plugin page) and checked at session start.

## Ledger, Balances and Coins
- `xlocal_reward_events` is the append-only audit source. Idempotency key: `(user_id, reference_id, currency)`; listening payout references are `{session_uuid}:chunk:{index}` with separate points and XP rows sharing a reference.
- `xlocal_user_reward_balances` and `xlocal_user_listening_stats` are per-user projections keyed by `user_id` (not independent ledgers). New projections start at 0 points, 0 XP, level 1.
- Payouts award only complete chunks of `reward_interval_seconds`; incomplete remainders carry forward. Evaluation is transactional with row locks on the session and projections.
- **Coins** are a third ledger currency (`XLocalRewardEvent::CURRENCY_COINS`). `XLocalRewardCurrencyService` implements a ledger-backed coin wallet — locking balance reads, idempotent credit/spend, and `InsufficientCoinsException` (in `modules/Reward/Exceptions/`) on overdraft. `coins_per_chunk` and `max_daily_listening_coins` bound listening-derived coins.
- Manual admin adjustments are validated (existing users, allowed currency, nonzero integer, bounded reason) and recorded with the acting admin's ID; projections floor at zero while the ledger keeps the requested amount.

## Levels and Streaks
- `XLocalLevelProgressionService` derives level from cumulative XP against thresholds sorted by level; at max level progress is `1.0`, otherwise clamped to `[0, 1]`. Level-ups append their own ledger events.
- `xlocal_user_listening_stats` tracks paid eligible time, total sessions, unique stations, streak state, and last listened time, with row-locked streak transitions (first qualification, consecutive day, same day, broken streak).
- The daily ceiling is enforced in whole chunks, deriving seconds already paid today from listening events and `max_daily_eligible_seconds` from config.

## Administration and Frontend
- Admin pages: `resources/js/pages/reward/admin/Settings.vue`, `Levels.vue`, `Ledger.vue`, `Sessions.vue` behind `auth` + `can:reward.manage` with `Gate::authorize` defense in depth. Admin controllers: `XLocalRewardSettingsController`, `XLocalRewardLevelsController`, `XLocalRewardLedgerController`, `XLocalRewardSessionsController`.
- Listener experience: `resources/js/pages/front/RewardsHub.vue` polls `rewards` and `history` every 15 seconds.
- Runtime settings: admin overrides are string values in the shared `settings` table read via `XLocalRewardSettings::get()` (`xlocal_reward_{key}`), with `modules/Reward/Config/xlocal_reward.php` as defaults (e.g. `reward_interval_seconds`, `heartbeat_interval_seconds`, `min_streak_qualifying_seconds`, `max_daily_eligible_seconds`, `coins_per_chunk`, `max_daily_listening_coins`).
- Locale strings live in `resources/js/locales/{en,id}/reward.json` and `rewards.json`.

## Cross-Module Consumers
```mermaid
graph LR
Reward["Reward Module<br/>XLocalRewardCurrencyService"] --> Coins["coins ledger"]
Ptcg["Ptcg Module<br/>pack opening / daily claim"] --> Bridge["App\\Services\\Ptcg\\RewardTrainerWallet"]
Bridge --> Coins
XPet["XPet Module<br/>daily listening quest"] --> Coins
XPet --> Exp["XP -> levels"]
```

**Diagram sources**
- [XLocalRewardCurrencyService.php](file://modules/Reward/Services/XLocalRewardCurrencyService.php)
- [RewardTrainerWallet.php](file://app/Services/Ptcg/RewardTrainerWallet.php)

- **Ptcg**: spends `config('xlocal-ptcg.pack_cost')` coins per pack and credits daily claim coins (`ptcg.currency.claim-daily`), through the app-shell bridge `app/Services/Ptcg/RewardTrainerWallet.php` (registered in `AppServiceProvider`) which honors the `xlocal_reward_ptcg_daily_claim_bonus` setting and maps double-claims to a 422 response.
- **XPet**: awards `xpet.daily_listening_reward_coins` (25) coins and `xpet.daily_listening_reward_exp` (50) XP for the daily listening quest.

Any change to coin accounting must keep both consumers' tests green (`tests/Feature/Ptcg/RewardCurrencyServiceTest.php`, `WalletBridgeTest.php`, `DailyClaimTest.php`, and the XPet feature tests).
