# xLocal Unified User Profile — Feature Plan

> **Author:** Andoru · **Brand:** xLocal
> **Status:** Draft v1 · **Date:** 2026-08-12
> **Owner:** new `modules/Profile` module (approved)

---

## 1. Vision

Every xLocal user gets **one identity across the whole app**: a personal profile at
`/x/{username}` that is _their_ page — avatar, banner, bio, level, streak, points,
badges, top stations, recently played, and favorites. The same identity (avatar +
level chip) appears everywhere: sidebar, header, and user menu. The profile is the
single hub that aggregates every domain (Reward, Radio) without those modules
depending back on it.

The psychological goal: users should feel **proud to be part of xLocal** — the
profile is something they want to customize, maintain, and show off.

## 2. Goals & non-goals

### Goals

- A public-facing profile page at `/x/{username}` that aggregates the user's data
  across modules.
- Identity fields users can own: avatar, banner, bio, handle, location, website.
- Profile privacy that defaults to **private** (guests see nothing unless the user
  opts in to public).
- A shared identity layer (avatar + level badge) reused across the app shell.
- A badge/achievement system that creates pride and shareable moments.
- Modern, premium UI consistent with the existing theme system (Tailwind v4 tokens,
  dynamic HSL colors, glassmorphism, subtle animation).

### Non-goals (v1)

- No direct-message or social feed features.
- No leaderboards or karma currencies (deferred to Milestone 3, see §5).
- No per-widget visibility controls (single profile-level visibility switch only).
- No changes to the auth/registration flow beyond lazy profile creation.
- No changes to shared `resources/js/components/ui` base components and no new
  frontend dependencies (cropperjs already covers avatar cropping).

## 3. Decisions (confirmed)

| #   | Question         | Decision                                                                                                                                     |
| --- | ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Module placement | New **`modules/Profile`** module, discovered by Core like Reward/Banner.                                                                     |
| 2   | Privacy & URL    | Default **private**; owner always sees their own profile; guests get **404** unless the user sets it public. URL: **`/x/{username}`**.       |
| 3   | MVP scope        | **Milestone 1** ships identity + unified hub + favorites. Per-user track history + badges land in **Milestone 2**. (Rationale in §5.)        |
| 4   | Social features  | **Deferred to Milestone 3.** Focus v1 on a polished identity hub; social (follow/kudos/leaderboards) needs moderation and anti-abuse design. |

## 4. Design references & psychology

| Reference                                                                                                                                                                       | What to take                                                                                           |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| [Spotify Wrapped](https://theconversation.com/the-marketing-genius-of-spotify-wrapped-270135)                                                                                   | Identity + shareability: "belonging vs. standing out". Wrapped-style recap cards create pride moments. |
| [Duolingo](https://www.hbs.edu/faculty/Pages/item.aspx?num=66865) / [RevenueCat gamification guide](https://www.revenuecat.com/blog/growth/gamification-in-apps-complete-guide) | Streaks, XP, badges; streak is the #1 retention lever. Make the streak feel precious (loss aversion).  |
| GitHub profile                                                                                                                                                                  | Contribution calendar = a visual identity of consistency. Our version: a "listening calendar".         |
| Steam profile                                                                                                                                                                   | Level + badges + curated showcases = the strongest "proud to show this off" mechanic.                  |
| PlayStation / Xbox                                                                                                                                                              | Trophy rarity tiers (common → legendary) make achievements feel valuable.                              |
| Strava                                                                                                                                                                          | Achievements, personal records, dark gradient hero — premium athletic aesthetic.                       |
| Last.fm / Letterboxd                                                                                                                                                            | Taste profiles: top stations/genres/tracks, recently played.                                           |
| Foursquare Swarm                                                                                                                                                                | Local loyalty badges ("most loyal listener of station X") — extra relevant for local radio.            |

**Psychology levers mapped to features:**

- **Identity & ownership** — avatar, banner, bio, handle; profile completion prompt.
- **Competence & progression** — level ring, XP bar, "next level in ~2h of listening".
- **Relatedness & status** — level badge next to the avatar everywhere; badge rarity.
- **Shareable pride** — recap cards, top-% rankings (M3).
- **Variable reward** — surprise badge unlocks ("You discovered 5 stations this week").

## 5. Milestones

### Milestone 1 — Foundation + Unified Hub (first release)

Deliverables:

- `modules/Profile` scaffold (manifest, provider, config, migrations).
- `xlocal_user_profiles` 1:1 table (username, avatar, banner, bio, location, website,
  visibility) with lazy creation on first visit to `/settings/profile`.
- Username service (auto-generate `user{id}`; validate `[a-z0-9._-]{3,30}`; unique).
- Avatar/banner upload with client-side crop (reuse existing `ImageCropper.vue` +
  cropperjs) and WebP storage (reuse `RadioImageUploadService` conversion pattern
  via a Profile-owned `XLocalAvatarStorageService`); uploaded through the identity
  form's multipart PATCH (no separate API endpoint).
- Extend `/settings/profile` with identity sections (avatar, banner, bio, handle,
  visibility toggle).
- Public profile page `GET /x/{username}` rendering:
    - hero (banner, avatar, handle, bio, join date, level badge)
    - stats strip (level/XP ring, points, streak, listening time, sessions)
    - recently played **stations** (already computable from `xlocal_listening_sessions`)
    - **favorite stations grid** (reuses the existing `radio_station_follows` heart
      system — no new table)
    - reward history (reuse `xlocal_reward_events`)
- Shared identity: `auth.user.profile` Inertia prop; "My Profile" in the user menu;
  level chip in the header/sidebar.
- i18n (`profile.json` in `en/` + `id/`), PHPUnit + Vitest coverage, all CI gates.
- All UI composed from the existing shadcn-vue library (`resources/js/components/ui`)
  per §6.6 — no raw-div recreations of `Card`, `Badge`, `Avatar`, forms, or dialogs.

**Why reuse station follows:** the app already has a follow system with a heart
button on station pages (`radio_station_follows`). Reusing it for the profile's
"Favorite Stations" grid means zero new playback or player changes, and one
favorite action works everywhere. (Implemented 2026-08-12.)

### Milestone 2 — Taste, Calendar & Badges

Deliverables:

- `xlocal_user_play_events` in the Radio module (user + station + track + artwork
  snapshot + timestamp), written by the player on track change (throttled /
  idempotent per track+station+day). Powers:
    - recently played tracks
    - top tracks / genres / stations
    - listening calendar (GitHub-style heatmap)
- Badge engine in the Profile module: `xlocal_badges` (key, i18n name/description,
  icon, rarity) + `xlocal_user_badges` (earned_at). `XLocalBadgeService` awards
  badges from Reward events and play events.
- Initial badge set: first listen, 3/7/30-day streaks, level 5/10, 10/50 stations
  discovered, "Loyal Listener of {station}".
- Badge showcase section on the profile (Steam-style grid with rarity colors).

### Milestone 3 — Social & Shareable Pride (optional / later)

Deliverables:

- Follow/followers, kudos on profiles.
- Top-% rankings ("top 5% of listeners").
- Wrapped-style shareable recap cards rendered as server-side SVG (same approach as
  the existing PWA icon generation — no new rendering dependency).

**Why deferred:** follow/leaderboard features require moderation and anti-abuse
design (spam, privacy edge cases). Ship identity + pride first; social rides on top
later.

## 6. Architecture

### 6.1 Module layout

```
modules/Profile/
├── AUTHORS.md                          # brand/author footprint
├── Config/xlocal_profile.php           # default visibility, avatar sizes, badge defaults
├── Database/Migrations/
│   ├── 2026_08_12_100000_create_xlocal_user_profiles_table.php
│   ├── 2026_08_12_110000_create_xlocal_badges_tables.php        # M2
│   └── 2026_08_12_120000_seed_xlocal_badges.php                 # M2
├── Http/Controllers/
│   ├── XLocalProfileController.php          # GET /x/{username}
│   ├── XLocalProfileSettingsController.php  # PATCH /settings/profile/identity
├── Http/Requests/XLocalProfileIdentityRequest.php
├── Models/XLocalUserProfile.php
├── Models/XLocalBadge.php                   # M2
├── Models/XLocalUserBadge.php               # M2
├── Providers/ProfileServiceProvider.php
├── Routes/web.php
└── Services/
    ├── XLocalUsernameService.php
    ├── XLocalAvatarStorageService.php
    ├── XLocalProfileAggregatorService.php
    └── XLocalBadgeService.php                # M2
```

Radio-module additions (owned by Radio, read by Profile). Favorites need no new
Radio code — `radio_station_follows` + the existing heart button are reused:

```
modules/Radio/
└── Database/Migrations/2026_08_12_100200_create_xlocal_user_play_events_table.php    # M2
```

### 6.2 Data model

**`xlocal_user_profiles`** (Profile, M1) — 1:1 with `users`:

| Column                      | Type                     | Notes                             |
| --------------------------- | ------------------------ | --------------------------------- |
| `user_id`                   | PK / FK `users`          | cascade delete                    |
| `username`                  | string, unique index     | `[a-z0-9._-]{3,30}`               |
| `avatar_path`               | string, nullable         | WebP in `public/profiles/avatars` |
| `banner_path`               | string, nullable         | WebP in `public/profiles/banners` |
| `bio`                       | text, nullable           | max 500 chars                     |
| `location`                  | string, nullable         |                                   |
| `website`                   | string, nullable         | validated URL                     |
| `visibility`                | enum(`private`,`public`) | default `private`                 |
| `created_at` / `updated_at` | timestamps               |                                   |

**Favorite stations** (M1): no new table — reuses the existing
`radio_station_follows` pivot (`User::followedStations()`, `RadioStation::followers()`).
The profile "Favorite Stations" grid lists the user's followed stations, newest
follow first.

**`xlocal_user_play_events`** (Radio, M2):

| Column                             | Type                        | Notes                        |
| ---------------------------------- | --------------------------- | ---------------------------- |
| `id`                               | PK                          |                              |
| `user_id`                          | FK `users`                  | cascade delete               |
| `station_id`                       | FK `radio_stations`         |                              |
| `track_id` / `track_variant_id`    | FK `radio_tracks`, nullable |                              |
| `title` / `artist` / `artwork_url` | strings                     | snapshot at play time        |
| `played_at`                        | timestamp                   | index `(user_id, played_at)` |
| `created_at`                       | timestamp                   |                              |

Idempotency: unique on `(user_id, track_id, station_id, DATE(played_at))` or a
dedicated `play_key` hash.

**`xlocal_badges` + `xlocal_user_badges`** (Profile, M2):

- `badges`: `key` (unique), `name_key` / `description_key` (i18n keys), `icon`
  (lucide name), `rarity` (`common|rare|epic|legendary`), `sort_order`.
- `user_badges`: unique `(user_id, badge_id)`, `earned_at`.

**Migration ordering:** Profile and Radio migrations must not create foreign keys
to each other's new tables (joins happen at query time), so migration order across
modules stays irrelevant.

### 6.3 Routes

| Method | URL                          | Name                      | Access                                                  |
| ------ | ---------------------------- | ------------------------- | ------------------------------------------------------- |
| GET    | `/x/{username}`              | `profile.show`            | public profile → anyone; private → owner only, else 404 |
| PATCH  | `/settings/profile/identity` | `profile.identity.update` | `auth`                                                  |
| POST   | `/api/v1/plays`              | `api.plays.store`         | `auth` (Radio, M2)                                      |

Notes:

- `/x/` prefix is intentionally collision-safe — never use a bare
  `/{username}` wildcard (it would shadow existing front routes). Register the
  profile route after specific front routes regardless.
- M1 has no API routes: avatar/banner uploads ride the identity PATCH (multipart),
  and station following uses the existing `POST radio/{id}/follow` route.
- New controllers are consumed from Vue via Wayfinder-generated actions (e.g.
  `XLocalProfileController.show()`), never hardcoded URLs.

### 6.4 Privacy & authorization

- `visibility = private` (default): the profile is **404 for everyone except the
  owner** (do not reveal that the profile exists).
- `visibility = public`: anyone (including guests) can view.
- The owner always sees their own profile regardless of visibility.
- Enforcement lives in `XLocalProfileController::show()` (single choke point):
  resolve `XLocalUserProfile` by username → if private and `auth()->id() !== user_id`,
  `abort(404)`.
- Avatar URLs are public storage URLs (already the convention for station images).

### 6.5 Shared identity integration (app shell)

- `HandleInertiaRequests` shares a thin `auth.user.profile` summary:
  `{ username, avatar_url, level, xp, points, current_streak_days, profile_url }`,
  produced by `XLocalProfileAggregatorService` (Reward data read downstream; no
  import cycle).
- `NavUser`/`UserMenuContent`: add **"My Profile"** item → `/x/{username}`.
- `FrontHeader`/`FrontSidebar`: small level chip next to the avatar when a profile
  exists (reward plugin enabled or not — level belongs to the identity layer).
- Profile row is created lazily by `XLocalUsernameService::ensureFor()` on first
  visit to `/settings/profile`; the header/sidebar summary simply returns `null`
  until the row exists (no writes on every request).

### 6.6 Frontend structure

```
resources/js/pages/front/Profile.vue    # unified hub page (FrontLayout, like RewardsHub)
resources/js/pages/front/profile/
├── ProfileHero.vue
├── ProfileStatsGrid.vue
├── LevelProgressCard.vue
├── FavoriteStationsGrid.vue       # M1
├── RecentStationsList.vue
├── RewardHistoryCard.vue
├── BadgeGrid.vue                  # M2
├── ListeningCalendar.vue          # M2
└── TasteSection.vue               # M2

resources/js/pages/settings/
├── Profile.vue (extend)
└── profile/
    ├── ProfileIdentityForm.vue        # avatar/banner/bio/handle/location/website
    └── ProfileVisibilityCard.vue      # private ↔ public toggle
```

**UI conventions — shadcn-vue first (mandatory):**

- Compose every view from the existing source-owned shadcn-vue library
  (`resources/js/components/ui`, `new-york-v4` style): `Card`/`CardHeader`/
  `CardTitle`/`CardContent`, `Badge`, `Avatar`, `Button`, `Input`, `Label`,
  `DropdownMenu`, `Dialog`/`Sheet`, `Tabs`, `Skeleton`, `Tooltip`, etc. Do not
  recreate their visual styles with raw elements.
- Import components from the directory barrel (`index.ts`), merge classes with
  `cn()` from `resources/js/lib/utils.ts`, use `cva` for new reusable variants,
  and pull icons from `@lucide/vue`.
- Feature-local composed components live near the feature (e.g.
  `pages/profile/show/`), never inside `resources/js/components/ui`.
- Only add a primitive to the ui library if it is genuinely missing; follow the
  repo rules: pinned shadcn-vue version, explicit component name, reviewed diff,
  and no regression to existing default variants/dimensions/focus rings.
- **Forms:** identity/visibility fields grouped into responsive Cards; Save and
  Restore actions live in the top-right page header next to the title/description
  (existing admin/settings pattern); outer wrapper `space-y-6 p-6`, left-aligned,
  never `max-w-5xl mx-auto` centering. Every control gets a matching `Label`
  (`for`/`id`) and forwards `disabled`/`required`/`aria-invalid`.
- **Visibility toggle:** if a `Checkbox` is used, bind `v-model:checked` with a
  reactive `:key` (e.g. `:key="form.is_public ? 'public' : 'private'"`); if a
  Switch/Tabs control is used instead, keep it a shadcn/Reka primitive.
- **Multipart booleans:** the identity form includes file fields, so it submits
  `multipart/form-data`; any boolean sent with it must be normalized with
  `$request->boolean(...)` in `XLocalProfileIdentityRequest::prepareForValidation()`
  before validation.
- **Accessibility:** preserve Reka focus management/portals/`data-state` hooks;
  dialogs get translated titles (+ descriptions); icon-only controls get
  translated `aria-label`s; never remove `focus-visible` rings; user-visible and
  assistive strings always go through i18n.

**Design system (premium feel):**

- Theme tokens only — dynamic HSL colors always wrapped in `hsl(...)` so Tailwind
  v4 keeps them; respect `radius` + dark mode.
- Gradient hero with blurred backdrop (`backdrop-blur`), glass cards, `rounded-2xl`,
  big display numbers, hover-lift transitions — consistent with `StationHeroHeader`
  and `RewardsHub`.
- Level-up celebration is in-page CSS/JS animation (no new dependency; if canvas
  confetti is wanted, add a dependency only with approval).
- Inertia deferred/optional props for the heavy sections (history, taste) with
  skeleton/empty states, per Inertia v3 conventions.
- Implementation must activate companion skills: `tailwindcss-development`,
  `inertia-vue-development`, `i18n`, and `wayfinder-development` (components calling
  backend routes use generated Wayfinder actions).

### 6.7 i18n

- New namespace file `resources/js/locales/{en,id}/profile.json` (keys under
  `profile.*`), alphabetically sorted, both locales in the same change.
- Badge names/descriptions are i18n keys stored on the badge definition, not raw
  strings.
- Gate: `node resources/js/build/audit-translations.js` → `0 unique missing keys`.

## 7. Brand & author footprint

Because this code will be shared with coworkers, every new artifact carries the
brand and authorship explicitly:

- **Brand:** new tables use the `xlocal_` prefix (`xlocal_user_profiles`,
  `xlocal_station_favorites`, ...); new public classes use the house `XLocal`
  prefix (`XLocalProfileAggregatorService`, matching `XLocalUserRewardBalance`,
  `XLocalStationController`, ...); config key is `xlocal_profile`; `module.json`
  description names xLocal (see `modules/Reward/module.json` for the pattern).
- **Author:** `@author Andoru` PHPDoc block on every new Profile module class;
  `modules/Profile/AUTHORS.md` marker file; this plan's header.

## 8. Testing & CI gates

New tests:

```
tests/Feature/Profile/
├── ProfileVisibilityTest.php        # private 404 / owner access / public guest access
├── ProfileSettingsTest.php          # identity update, username validation
├── ProfileSettingsTest.php          # avatar/banner upload, removal, replacement
└── ProfileAggregatorTest.php        # payload shape + favorites (followed stations)
tests/Unit/Profile/XLocalUsernameServiceTest.php
resources/js/pages/front/profile/__tests__/*.test.ts  # Vitest
```

Vitest coverage follows the shadcn-vue conventions: focused tests for composed
components — prop/event forwarding, reactive checkbox `:key` behavior, avatar-crop
dialog semantics, and object-URL cleanup after upload/cancel (per
`resources/js/components/ui/**/__tests__` examples).

**Implemented 2026-08-12:** `tests/Feature/Profile/` (3 files),
`tests/Unit/Profile/XLocalUsernameServiceTest.php`, and
`resources/js/pages/front/profile/__tests__/FavoriteStationsGrid.test.ts`.
Full gate status after M1: 377 PHP tests + 125 frontend tests pass; lint, Pint,
PHPStan, `types:check`, `audit-translations`, `composer validate`, and
`composer audit` all green. The `RadioStation` relations `metadataCache()` and
`routeAlias()` gained generic PHPDoc return types, and the now-stale PHPStan
baseline entries for those errors were removed.

Pre-merge gates (from `.github/workflows/tests.yml`), all must pass:

1. `npm run lint`
2. `php artisan test --parallel`
3. `vendor/bin/pint --test` (touched files clean)
4. `node resources/js/build/audit-translations.js` → 0 missing
5. `composer validate`
6. `composer audit`
7. `npm run types:check`
8. `vendor/bin/phpstan analyse`

## 9. Risks & open questions

- **Per-user play capture (M2)** requires a player change: the client already
  sends heartbeats; extend it (or add a throttled track-change endpoint) with an
  idempotency key. Without this, "recently played tracks" is impossible — station
  history is global, not per-user.
- **Server GD dependency** for WebP conversion already exists via
  `RadioImageUploadService` (with raw fallback); the avatar service follows the
  same pattern.
- **Username backfill:** lazy creation avoids backfilling existing users; auto
  `user{id}` handles would-be collisions.
- **SEO:** public profiles should render proper `Head` title/description; private
  profiles stay 404 (nothing to index).
- **Open question:** should station-level "Loyal Listener" badges be visible to
  station owners (partner dashboard) in M3?

## 10. References

- Spotify Wrapped psychology — [The Conversation](https://theconversation.com/the-marketing-genius-of-spotify-wrapped-270135), [Fast Company](https://www.fastcompany.com/91453511/spotify-wrapped-genius-marketing)
- Duolingo streak case study — [Harvard Business School](https://www.hbs.edu/faculty/Pages/item.aspx?num=66865)
- Gamification mechanics — [RevenueCat](https://www.revenuecat.com/blog/growth/gamification-in-apps-complete-guide)
- Profile page anatomy/examples — [Gravatar blog](https://blog.gravatar.com/2025/07/04/user-profile-page-examples/)
- Premium profile UI inspiration — [Dribbble](https://dribbble.com/shots/27467284-Creator-Profile-UI-Balancing-Social-Proof)

---

_Prepared by Andoru for the xLocal team. Implementation order: Milestone 1 → 2 → 3,
with a PR per milestone on the `ongoing` branch._
