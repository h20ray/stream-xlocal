---
name: profile-development
description: "Develop and review this project's Profile domain. Activate for listener profiles, handles/usernames, avatars or banner uploads, profile visibility, the unified profile aggregation, or changes under modules/Profile, resources/js/pages/settings/profile, resources/js/locales/*/profile.json, and tests/Feature/Profile."
license: MIT
metadata:
    author: project
---

# Profile Development

Use this skill for the unified listener profile: public handle, avatar, banner, bio, visibility, and cross-module aggregation.

## Coordinate Companion Skills

- `laravel-best-practices` for PHP changes; `inertia-vue-development` for the settings/profile pages.
- `wayfinder-development` for frontend route calls; `i18n` for visible strings.
- `fortify-development` for account security (password, 2FA, passkeys) — that is NOT this module.

## Domain Map

| Concern | Primary location |
| --- | --- |
| Provider, routes (web only) | `modules/Profile/Providers/ProfileServiceProvider.php`, `modules/Profile/Routes/web.php` |
| Profile model (table `xlocal_user_profiles`, unique `username`) | `modules/Profile/Models/XLocalUserProfile.php` |
| Cross-module aggregation | `modules/Profile/Services/XLocalProfileAggregatorService.php` |
| Handle semantics | `modules/Profile/Services/XLocalUsernameService.php` |
| Avatar storage | `modules/Profile/Services/XLocalAvatarStorageService.php` |
| Controllers | `XLocalProfileController.php`, `XLocalProfileSettingsController.php` |
| Frontend | `resources/js/pages/settings/profile/` |
| Locales | `resources/js/locales/{en,id}/profile.json` |
| Tests | `tests/Feature/Profile/` (3 files), `tests/Unit/Profile/` (1 file) |

## Rules

- Profile fields: `username` (string 30, unique), `avatar_path`, `banner_path`, `bio` (500), `location`, `website`, `visibility` (default `private`, indexed). One row per user (`user_id` PK, cascade delete).
- Handle uniqueness and validation belong in `XLocalUsernameService` — do not duplicate the rules in controllers or Form Requests.
- Avatar/banner uploads go through `XLocalAvatarStorageService` with the same storage-disk discipline used by PWA icons; use `Storage::fake()` in tests.
- The aggregator composes Reward stats, XPet, and listening signals into one payload — keep it read-only across module boundaries; never let Profile write into other modules' tables.
- Visibility defaults to `private`: any new public profile data must respect the `visibility` flag and be covered by an authorization test.
- This module has no config, no API routes, and is the only module with an `AUTHORS.md`; keep it that way unless a task explicitly calls for more.
- i18n: all strings via `profile.*` keys in both locales; audit gate must report 0 missing.
