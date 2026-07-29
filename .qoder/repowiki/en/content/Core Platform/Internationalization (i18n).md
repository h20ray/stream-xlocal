# Internationalization (i18n)

<cite>
**Referenced Files in This Document**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)
- [app.blade.php](file://resources/views/app.blade.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Dependency Analysis](#dependency-analysis)
7. [Performance Considerations](#performance-considerations)
8. [Troubleshooting Guide](#troubleshooting-guide)
9. [Conclusion](#conclusion)
10. [Appendices](#appendices)

## Introduction
This document explains the internationalization (i18n) framework used by Stream XLocal, focusing on dual-language support for English and Indonesian. It covers:
- Backend translation organization using PHP arrays under the lang directory
- Frontend translation system using JSON files per locale and feature area
- Client-side i18n composable implementation for language switching and locale detection
- Practical guidance for adding languages, translating dynamic content, pluralization strategies, maintenance practices, fallback behavior, and performance considerations for large translation sets

## Project Structure
The project uses a hybrid i18n approach:
- Backend (PHP/Laravel): Translation keys are stored as PHP arrays under lang/en and lang/id. A top-level id.json is present for potential shared or global keys.
- Frontend (Vue/TypeScript): Translations are organized as JSON files under resources/js/locales/{locale}/. Each feature area has its own file (for example, common, auth, dashboard, front, menu, player, radio, settings, users, banner, partner). The frontend initializes an i18n instance and exposes a composable to components.

```mermaid
graph TB
subgraph "Backend (Laravel)"
L_en["lang/en/*.php"]
L_id["lang/id/*.php"]
L_id_json["lang/id.json"]
end
subgraph "Frontend (Vue/TS)"
F_init["resources/js/app.ts"]
F_i18n["resources/js/lib/i18n.ts"]
F_locales_en["resources/js/locales/en/*.json"]
F_locales_id["resources/js/locales/id/*.json"]
end
subgraph "Views"
V_app["resources/views/app.blade.php"]
end
F_init --> F_i18n
F_i18n --> F_locales_en
F_i18n --> F_locales_id
V_app --> L_en
V_app --> L_id
V_app --> L_id_json
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)
- [app.blade.php](file://resources/views/app.blade.php)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [app.blade.php](file://resources/views/app.blade.php)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)

## Core Components
- Backend translations (PHP arrays)
  - Organized by language directories under lang/en and lang/id.
  - Feature-specific files exist for authentication, validation, pagination, passwords, offline messages, settings, and more.
  - A top-level id.json exists at lang/id.json, which may be used for shared or global keys.
- Frontend translations (JSON)
  - Organized by locale directories under resources/js/locales/{locale}/.
  - Each feature area has its own JSON file (for example, common, auth, dashboard, front, menu, player, radio, settings, users, banner, partner).
- Frontend i18n initialization and composable
  - The application bootstrap imports and configures the i18n library via resources/js/lib/i18n.ts.
  - The main app entrypoint wires up the i18n instance into the Vue application via resources/js/app.ts.
  - A composable is provided to access translations and switch locales from components.

Practical usage patterns:
- Accessing translations in Blade views through Laravel’s translation helpers.
- Using the frontend composable to read localized strings and change the active locale at runtime.

**Section sources**
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [app.ts](file://resources/js/app.ts)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)

## Architecture Overview
The i18n architecture spans both server and client sides:
- Server-side: Laravel loads translations from lang/{locale}/*.php and provides helpers for Blade and controllers.
- Client-side: The Vue app initializes an i18n instance that loads JSON files per locale and exposes a composable for components to consume translations and switch locales.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant App as "Vue App (app.ts)"
participant I18n as "i18n Setup (lib/i18n.ts)"
participant Locales as "Locale JSON Files"
participant Component as "Vue Component"
Browser->>App : Load page
App->>I18n : Initialize with default locale
I18n->>Locales : Load en/*.json and id/*.json
I18n-->>App : i18n instance ready
Component->>I18n : t("key") / setLocale()
I18n-->>Component : Localized string
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)

## Detailed Component Analysis

### Backend Translation Organization (PHP Arrays)
- Directory structure:
  - lang/en contains feature-specific files such as authentication, validation, pagination, passwords, offline messages, and settings.
  - lang/id mirrors these files for Indonesian localization.
  - A top-level lang/id.json is present, potentially for shared or global keys.
- Usage:
  - Blade templates and backend code use Laravel’s translation helpers to resolve keys based on the current locale.
- Maintenance:
  - Keep keys consistent across en and id directories.
  - Use descriptive key names grouped by feature.

**Section sources**
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)

### Frontend Translation System (JSON Files)
- Directory structure:
  - resources/js/locales/en and resources/js/locales/id each contain multiple JSON files aligned with features (for example, common, auth, dashboard, front, menu, player, radio, settings, users, banner, partner).
- Loading strategy:
  - The i18n setup imports and registers all necessary locale files during initialization.
- Consumption:
  - Components call the exposed composable to retrieve localized strings and to switch locales at runtime.

```mermaid
flowchart TD
Start(["App Boot"]) --> InitI18n["Initialize i18n with default locale"]
InitI18n --> LoadEn["Load en/*.json"]
InitI18n --> LoadId["Load id/*.json"]
LoadEn --> Ready["i18n Instance Ready"]
LoadId --> Ready
Ready --> UseT["Components call t('key')"]
Ready --> Switch["Components call setLocale('id'|'en')"]
```

**Diagram sources**
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)

**Section sources**
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)

### Client-Side i18n Composable and Locale Detection
- Initialization:
  - The main app entrypoint configures the i18n instance and integrates it with the Vue application.
- Locale detection:
  - The i18n setup determines the initial locale (for example, from user preferences or defaults).
- Runtime switching:
  - The composable exposes methods to get the current locale, translate keys, and switch locales without reloading the page.

```mermaid
sequenceDiagram
participant Comp as "Vue Component"
participant Cmp as "useI18n Composable"
participant I18n as "i18n Instance"
participant Store as "Locale State"
Comp->>Cmp : Call t("key")
Cmp->>I18n : Resolve translation for current locale
I18n-->>Cmp : Return localized string
Comp->>Cmp : Call setLocale("id")
Cmp->>Store : Persist new locale
Cmp->>I18n : Update active locale
I18n-->>Comp : Reactive updates across components
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)

### Adding a New Language (Step-by-Step)
- Backend:
  - Create a new directory under lang (for example, lang/fr) mirroring existing feature files.
  - Translate keys in each corresponding file.
  - If needed, add any shared keys to a top-level JSON file similar to lang/id.json.
- Frontend:
  - Create a new directory under resources/js/locales/{new_locale}/.
  - Add JSON files matching the existing feature layout (for example, common.json, auth.json, etc.).
  - Ensure the i18n setup includes the new locale files during initialization.
- Testing:
  - Verify Blade rendering and frontend component rendering for the new locale.
  - Confirm runtime switching works if supported.

[No sources needed since this section provides general guidance]

### Translating Dynamic Content
- Backend:
  - Use Laravel’s translation helpers with placeholders where dynamic values are required.
- Frontend:
  - Pass parameters to the translation function when calling the composable to interpolate dynamic values.
- Best practices:
  - Keep placeholders consistent across locales.
  - Avoid embedding formatting logic inside translation keys; handle formatting in the UI layer.

[No sources needed since this section provides general guidance]

### Handling Pluralization
- Backend:
  - Use Laravel’s pluralization helpers to select the correct form based on count.
- Frontend:
  - Use the i18n library’s pluralization features to render singular/plural forms conditionally.
- Strategy:
  - Define plural forms in translation files and pass the count parameter when resolving.

[No sources needed since this section provides general guidance]

### Fallback Strategies
- Backend:
  - Laravel falls back to the configured default locale when a key is missing in the active locale.
- Frontend:
  - Configure the i18n instance to fall back to a default locale (for example, English) when a key is missing in the active locale.
- Recommendation:
  - Maintain a complete set of keys in the default locale to ensure consistent fallback behavior.

[No sources needed since this section provides general guidance]

### Performance Considerations for Large Translation Sets
- Backend:
  - Cache compiled translations in production environments.
  - Avoid loading unnecessary translation files by scoping keys to features.
- Frontend:
  - Lazy-load locale files only when needed to reduce initial bundle size.
  - Split translations by feature to avoid loading unused keys.
  - Prefer tree-shaking and bundler optimizations to include only active locale assets.

[No sources needed since this section provides general guidance]

## Dependency Analysis
The i18n system depends on:
- Backend:
  - Laravel’s translation loader reading from lang/{locale}/*.php and optional top-level JSON files.
- Frontend:
  - The i18n setup importing locale JSON files and exposing a composable to components.
  - The main app integrating the i18n instance into the Vue application.

```mermaid
graph LR
EnFiles["lang/en/*.php"] --> Laravel["Laravel Translator"]
IdFiles["lang/id/*.php"] --> Laravel
IdJson["lang/id.json"] --> Laravel
AppTs["resources/js/app.ts"] --> I18nTs["resources/js/lib/i18n.ts"]
I18nTs --> EnJson["resources/js/locales/en/*.json"]
I18nTs --> IdJsonFs["resources/js/locales/id/*.json"]
I18nTs --> Composable["useI18n Composable"]
Composable --> Components["Vue Components"]
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [i18n.ts](file://resources/js/lib/i18n.ts)
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)

## Performance Considerations
- Backend:
  - Enable translation caching in production to avoid repeated file reads.
  - Keep translation files small and feature-scoped to minimize overhead.
- Frontend:
  - Lazy-load locale bundles to reduce initial payload.
  - Split translations by feature to avoid loading unused keys.
  - Use bundler optimizations to include only the active locale at runtime.
- General:
  - Monitor memory usage and network requests when scaling to many locales.
  - Profile translation resolution paths to identify bottlenecks.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Missing keys:
  - Ensure the key exists in the active locale and verify fallback configuration.
  - Check that the i18n setup includes the relevant locale files.
- Locale not applied:
  - Confirm the locale state is persisted and reactive updates propagate to components.
  - Validate that the i18n instance is initialized before components attempt to use translations.
- Inconsistent keys between locales:
  - Run a diff check between en and id translation files to detect missing entries.
- Performance regressions:
  - Investigate whether too many locale files are loaded eagerly; consider lazy-loading.
  - Review bundle size impact of including multiple locales.

[No sources needed since this section provides general guidance]

## Conclusion
Stream XLocal implements a robust dual-language i18n framework combining Laravel’s backend translation system with a modular frontend JSON-based approach. The architecture supports clear separation of concerns, easy addition of new languages, and runtime locale switching. By following the recommended practices for maintenance, fallback strategies, and performance optimization, teams can scale the i18n system effectively as the application grows.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Reference: Backend Translation Files
- English:
  - Authentication, offline messages, pagination, passwords, settings, validation.
- Indonesian:
  - Actions, authentication, HTTP statuses, offline messages, pagination, passwords, settings, validation.
- Shared/global:
  - Top-level id.json for potential shared keys.

**Section sources**
- [en_auth.php](file://lang/en/auth.php)
- [en_offline.php](file://lang/en/offline.php)
- [en_pagination.php](file://lang/en/pagination.php)
- [en_passwords.php](file://lang/en/passwords.php)
- [en_settings.php](file://lang/en/settings.php)
- [en_validation.php](file://lang/en/validation.php)
- [id_actions.php](file://lang/id/actions.php)
- [id_auth.php](file://lang/id/auth.php)
- [id_http_statuses.php](file://lang/id/http-statuses.php)
- [id_offline.php](file://lang/id/offline.php)
- [id_pagination.php](file://lang/id/pagination.php)
- [id_passwords.php](file://lang/id/passwords.php)
- [id_settings.php](file://lang/id/settings.php)
- [id_validation.php](file://lang/id/validation.php)
- [id.json](file://lang/id.json)

### Reference: Frontend Translation Files
- English:
  - common, auth, dashboard, front, menu, player, radio, settings, users, banner, partner.
- Indonesian:
  - common, auth, dashboard, front, menu, player, radio, settings, users, banner, partner.

**Section sources**
- [common.json](file://resources/js/locales/en/common.json)
- [auth.json](file://resources/js/locales/en/auth.json)
- [dashboard.json](file://resources/js/locales/en/dashboard.json)
- [front.json](file://resources/js/locales/en/front.json)
- [menu.json](file://resources/js/locales/en/menu.json)
- [player.json](file://resources/js/locales/en/player.json)
- [radio.json](file://resources/js/locales/en/radio.json)
- [settings.json](file://resources/js/locales/en/settings.json)
- [users.json](file://resources/js/locales/en/users.json)
- [banner.json](file://resources/js/locales/en/banner.json)
- [partner.json](file://resources/js/locales/en/partner.json)
- [common_id.json](file://resources/js/locales/id/common.json)
- [auth_id.json](file://resources/js/locales/id/auth.json)
- [dashboard_id.json](file://resources/js/locales/id/dashboard.json)
- [front_id.json](file://resources/js/locales/id/front.json)
- [menu_id.json](file://resources/js/locales/id/menu.json)
- [player_id.json](file://resources/js/locales/id/player.json)
- [radio_id.json](file://resources/js/locales/id/radio.json)
- [settings_id.json](file://resources/js/locales/id/settings.json)
- [users_id.json](file://resources/js/locales/id/users.json)
- [banner_id.json](file://resources/js/locales/id/banner.json)
- [partner_id.json](file://resources/js/locales/id/partner.json)