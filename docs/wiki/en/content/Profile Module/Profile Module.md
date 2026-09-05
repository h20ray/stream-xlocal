# Profile Module

<cite>
**Referenced Files in This Document**
- [module.json](file://modules/Profile/module.json)
- [ProfileServiceProvider.php](file://modules/Profile/Providers/ProfileServiceProvider.php)
- [XLocalUserProfile.php](file://modules/Profile/Models/XLocalUserProfile.php)
- [XLocalProfileAggregatorService.php](file://modules/Profile/Services/XLocalProfileAggregatorService.php)
- [XLocalUsernameService.php](file://modules/Profile/Services/XLocalUsernameService.php)
- [XLocalAvatarStorageService.php](file://modules/Profile/Services/XLocalAvatarStorageService.php)
- [XLocalProfileController.php](file://modules/Profile/Http/Controllers/XLocalProfileController.php)
- [XLocalProfileSettingsController.php](file://modules/Profile/Http/Controllers/XLocalProfileSettingsController.php)
- [2026_08_12_create_xlocal_user_profiles_table.php](file://modules/Profile/Database/Migrations)
- [AUTHORS.md](file://modules/Profile/AUTHORS.md)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Profile Data and Services](#profile-data-and-services)
4. [Routing and Frontend](#routing-and-frontend)

## Introduction
The Profile module provides a unified listener profile: a public handle, avatar, banner, bio, and visibility controls, plus cross-module aggregation that composes a listener's Reward stats, XPet, and other domain signals into one profile view. It is web-only (no API routes, no config, single migration) and is the only module shipping an `AUTHORS.md`.

## Project Structure
```mermaid
graph TB
Prov["ProfileServiceProvider"]
Model["XLocalUserProfile<br/>table: xlocal_user_profiles"]
Agg["XLocalProfileAggregatorService"]
User["XLocalUsernameService"]
Ava["XLocalAvatarStorageService"]
Ctl["XLocalProfileController"]
Set["XLocalProfileSettingsController"]
Routes["Routes/web.php"]
Pages["resources/js/pages/settings/profile/"]
Prov --> Model
Prov --> Routes
Ctl --> Agg
Ctl --> User
Ctl --> Ava
Set --> Model
Routes --> Ctl
Routes --> Set
Pages --> Routes
```

**Diagram sources**
- [ProfileServiceProvider.php](file://modules/Profile/Providers/ProfileServiceProvider.php)
- [XLocalProfileController.php](file://modules/Profile/Http/Controllers/XLocalProfileController.php)

## Profile Data and Services
- `XLocalUserProfile` (one row per user, table `xlocal_user_profiles`, migration dated 2026-08-12) stores the handle, avatar path, banner, bio, and visibility flags.
- `XLocalUsernameService` owns handle/username semantics — uniqueness and validation for the public handle.
- `XLocalAvatarStorageService` handles avatar uploads and storage paths.
- `XLocalProfileAggregatorService` composes the unified profile from other modules' data (Reward balances/stats, XPet, listening history) so consumers get one payload instead of querying each module.

## Routing and Frontend
- `Routes/web.php` registers the profile and profile-settings routes (3 route definitions) consumed by `resources/js/pages/settings/profile/`; unified profile routing and listener access control landed with the profile settings revamp (September 2026).
- Account-level security (password, 2FA, passkeys) remains in the Fortify/Settings domain (`routes/settings.php`); this module owns the listener-facing profile identity instead.
- Coverage: `tests/Feature/Profile/` (3 files) and `tests/Unit/Profile/` (1 file).
