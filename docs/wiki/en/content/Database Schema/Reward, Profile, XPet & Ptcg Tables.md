# Reward, Profile, XPet & Ptcg Tables

<cite>
**Referenced Files in This Document**
- [2026_08_11_100001_create_xlocal_listening_sessions_table.php](file://modules/Reward/Database/Migrations/2026_08_11_100001_create_xlocal_listening_sessions_table.php)
- [2026_08_11_100002_create_xlocal_reward_events_table.php](file://modules/Reward/Database/Migrations/2026_08_11_100002_create_xlocal_reward_events_table.php)
- [2026_08_11_100003_create_xlocal_user_reward_balances_table.php](file://modules/Reward/Database/Migrations/2026_08_11_100003_create_xlocal_user_reward_balances_table.php)
- [2026_08_11_100004_create_xlocal_user_listening_stats_table.php](file://modules/Reward/Database/Migrations/2026_08_11_100004_create_xlocal_user_listening_stats_table.php)
- [2026_08_21_000001_add_coins_to_xlocal_user_reward_balances_table.php](file://modules/Reward/Database/Migrations/2026_08_21_000001_add_coins_to_xlocal_user_reward_balances_table.php)
- [2026_08_12_100000_create_xlocal_user_profiles_table.php](file://modules/Profile/Database/Migrations/2026_08_12_100000_create_xlocal_user_profiles_table.php)
- [2026_09_02_000001_create_xpets_table.php](file://modules/XPet/Database/Migrations/2026_09_02_000001_create_xpets_table.php)
- [2026_09_02_000002_create_xpet_items_table.php](file://modules/XPet/Database/Migrations/2026_09_02_000002_create_xpet_items_table.php)
- [2026_08_18_202102_create_pokemon_tcg_tables.php](file://modules/Ptcg/Database/Migrations/2026_08_18_202102_create_pokemon_tcg_tables.php)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Reward Module Tables](#reward-module-tables)
3. [Profile Module Tables](#profile-module-tables)
4. [XPet Module Tables](#xpet-module-tables)
5. [Ptcg Module Tables](#ptcg-module-tables)

## Introduction
These tables belong to the four modules added after the original core: Reward (loyalty economy), Profile (unified listener identity), XPet (gamified pet), and Ptcg (Pokémon TCG simulation). Reward and Ptcg are linked through the coins currency; XPet stores its own progression but consumes Reward coins/XP.

## Reward Module Tables

### `xlocal_listening_sessions`
UUID-keyed listening sessions validated for rewards.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | uuid PK | |
| `user_id` | FK → users | cascade delete |
| `station_id` | FK → radio_stations | cascade delete |
| `status` | string(20) index | `active` (default), `paused`, `completed`, `expired`, `invalid` |
| `started_at` / `last_heartbeat_at` | timestamp | heartbeat indexed for expiry scans |
| `ended_at` | timestamp nullable | |
| `sequence_number` | unsigned bigint | client heartbeat sequence, monotonic |
| `eligible_seconds` / `rewarded_seconds` | unsigned int | server-owned accounting |

Indexes: `(user_id, status)`, `status`, `last_heartbeat_at`.

### `xlocal_reward_events`
Append-only ledger. Idempotency is enforced by the unique key `(user_id, reference_id, currency)` (`xlocal_reward_events_idempotency_unique`).

| Column | Type | Notes |
| --- | --- | --- |
| `id` | uuid PK | |
| `user_id` | FK → users | cascade delete |
| `type` | string(40) index | `listening_reward`, `streak_bonus`, `level_up`, `admin_adjustment` |
| `amount` | int | signed; manual debits allowed |
| `currency` | string(20) index | `points`, `xp`, `coins` |
| `source` | string(50) | default `listening_session` |
| `reference_id` | string(191) index | e.g. `{session_uuid}:chunk:{index}` |
| `metadata` | json nullable | e.g. admin actor + reason |
| `created_at` | timestamp | `useCurrent`; no `updated_at` (immutable) |

### `xlocal_user_reward_balances`
Per-user projection, not an independent ledger. `user_id` is the primary key.

| Column | Type | Notes |
| --- | --- | --- |
| `points` / `xp` | unsigned bigint | floored at 0 even when ledger debits exist |
| `level` | unsigned int | default 1, derived from cumulative XP |
| `coins` | unsigned bigint | added 2026-08-21; wallet currency for Ptcg/XPet |

### `xlocal_user_listening_stats`
Per-user listening projection (`user_id` PK): `total_seconds`, `total_eligible_seconds`, `total_sessions`, `unique_stations_count`, `current_streak_days`, `last_qualifying_date`, `last_listened_at`.

## Profile Module Tables

### `xlocal_user_profiles`
One row per user (`user_id` PK, cascade delete).

| Column | Type | Notes |
| --- | --- | --- |
| `username` | string(30) unique | public handle |
| `avatar_path` / `banner_path` | string nullable | storage paths |
| `bio` | string(500) nullable | |
| `location` / `website` | string nullable | |
| `visibility` | string(20) index | default `private` |

## XPet Module Tables

### `xpets`
The user's pet — one per user (`user_id` FK unique, cascade delete).

| Column | Type | Notes |
| --- | --- | --- |
| `pet_name` | string(50) | default `xPet` |
| `custom_bubble` | string(100) nullable | custom speech bubble |
| `stage` | string(30) index | default `cat`; grows to `common`…`legendary` |
| `level` / `total_exp` | unsigned int | progression |
| `current_streak` / `longest_streak` | unsigned int | indexed with `total_exp` |
| `special_title` | string(100) nullable | honor title |
| `outfits`, `unlocked_skins`, `unlocked_accessories`, `unlocked_emotes`, `gacha_duplicates` | json nullable | cosmetic inventories |
| `is_hidden_from_garden` | boolean | default false |
| `last_listening_date` / `last_interaction_at` | date/timestamp nullable | quest + interaction tracking |

### `xpet_items`
Catalog of cosmetics (admin-managed).

| Column | Type | Notes |
| --- | --- | --- |
| `name` | string(100) unique | |
| `item_key` | string(100) nullable | |
| `type` | string(30) | `accessory`, `emote`, `skin` (indexed with `is_active`) |
| `rarity` | string(30) index | `common`…`legendary`, `special` |
| `price_coins` | unsigned int | shop price in Reward coins |
| `min_streak_required` | unsigned int | unlock gate |
| `stock` | int | `-1` = infinite |
| `is_custom` / `is_active` | boolean | |
| `drop_weight` | unsigned int | default 100 |
| `metadata` | json nullable | |

## Ptcg Module Tables
Created by one migration (`2026_08_18_202102_create_pokemon_tcg_tables.php`).

### `expansions`
String-PK card sets: `id`, `name`, `release_date`, `total_cards`, `cards_url`.

### `packs`
Booster packs: `id`, `expansion_id` (FK cascade), `name`, `image`, `image_png`.

### `cards`
Full card catalog, keyed by string `id` with `set_code` FK → expansions (cascade). Notable columns: `name`, `set_code`/`set_name`, `pack` (nullable, indexed), `release_date`, `type` (default `Pokémon`) and `subtype` (indexed), `stage`, `evolves_from`, `rarity` (indexed), `pack_points`, boolean flags `ex`/`mega`/`shiny`, `special_tags` json, `art_style`, `health`, `retreat`, `weakness`, `ability`/`attacks` json, `card_text`/`flavour_text` text, `artist`, `deck_builder_nr`, `image`/`image_png`, `alternate_versions` json.

### `user_cards`
A user's binder. `id`, `user_id` (FK cascade), `card_id` (FK → cards cascade), `quantity` (default 1), `first_acquired_at` (useCurrent). Unique on `(user_id, card_id)`.

### `user_pack_stats`
Per-user opening counter: `user_id` PK (cascade), `packs_opened_count` (default 0).
