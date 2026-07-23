# Theme & Appearance

<cite>
**Referenced Files in This Document**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [AppearanceTabs.vue](file://resources/js/components/AppearanceTabs.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [settings.php](file://routes/settings.php)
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
This document explains the theme and appearance management system, focusing on how visual customization options are persisted, applied, and switched across the application. It covers the backend architecture (ThemeSettingsController and ThemeService), the middleware that injects theme data into requests, the frontend integration using Vue.js composables and CSS custom properties, and practical guidance for creating custom themes, dynamic styling, and managing assets. It also addresses theme inheritance, fallback mechanisms, and performance considerations for smooth theme switching.

## Project Structure
The theme system spans both server-side and client-side layers:
- Backend: Controllers, services, models, migrations, middleware, and routes manage theme settings and expose them to the frontend.
- Frontend: Vue.js composables and components read and apply theme values via CSS custom properties and local storage.

```mermaid
graph TB
subgraph "Backend"
C["ThemeSettingsController"]
S["ThemeService"]
M["Middleware HandleAppearance"]
MD["Model Setting"]
DB["Database Settings Table"]
RT["Routes settings.php"]
end
subgraph "Frontend"
VUE["Vue App"]
CT["Composable useTheme"]
CA["Composable useAppearance"]
CP["Composable usePlayerTheme"]
TD["themes-data.ts"]
CPa["colorPalette.ts"]
AV["Page Appearance.vue"]
AT["Component AppearanceTabs.vue"]
BL["Blade app.blade.php"]
end
RT --> C
C --> S
S --> MD
MD --> DB
M --> VUE
VUE --> CT
VUE --> CA
VUE --> CP
CT --> TD
CT --> CPa
AV --> CT
AT --> CT
BL --> M
```

**Diagram sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [AppearanceTabs.vue](file://resources/js/components/AppearanceTabs.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [settings.php](file://routes/settings.php)

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [AppearanceTabs.vue](file://resources/js/components/AppearanceTabs.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [settings.php](file://routes/settings.php)

## Core Components
- ThemeSettingsController: Exposes endpoints to list available themes, update current theme, and persist layout preferences. It validates inputs and delegates persistence to ThemeService.
- ThemeService: Encapsulates theme resolution, merging defaults with user overrides, and reading/writing settings through the Setting model. It provides a normalized theme object consumed by the frontend.
- HandleAppearance Middleware: Injects the resolved theme configuration into Inertia responses so pages can render initial state without extra calls.
- Frontend Composables:
  - useTheme: Central composable for reading/writing theme keys, applying CSS custom properties, and syncing with local storage.
  - useAppearance: Higher-level API for toggling modes (e.g., light/dark), selecting palettes, and updating layout variants.
  - usePlayerTheme: Player-specific theme handling, allowing independent player visuals while sharing base palette.
- Theme Data and Palettes:
  - themes-data.ts: Registry of built-in themes and their metadata.
  - colorPalette.ts: Utilities for generating and validating color tokens.

Key responsibilities:
- Persistence: Store theme key, palette selection, and layout flags in the database via Setting model.
- Resolution: Merge default theme definitions with user overrides; fall back to safe defaults when missing.
- Application: Apply CSS custom properties at runtime and persist user preference in local storage.

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [Setting.php](file://app/Models/Setting.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

## Architecture Overview
The theme system follows a layered approach:
- Controller layer handles HTTP requests and validation.
- Service layer encapsulates business logic for theme resolution and persistence.
- Middleware ensures consistent initial state for SSR/Inertia.
- Frontend composables provide reactive access and immediate UI updates.

```mermaid
sequenceDiagram
participant Client as "Browser"
participant Router as "settings.php"
participant Ctrl as "ThemeSettingsController"
participant Svc as "ThemeService"
participant Model as "Setting"
participant DB as "Database"
participant MW as "HandleAppearance"
participant Blade as "app.blade.php"
participant Vue as "Vue App"
participant Comp as "useTheme / useAppearance"
Client->>Router : "GET/POST /settings/theme"
Router->>Ctrl : "Dispatch request"
Ctrl->>Svc : "Resolve or update theme"
Svc->>Model : "Read/Write Setting"
Model->>DB : "Query/Update"
DB-->>Model : "Result"
Model-->>Svc : "Normalized theme"
Svc-->>Ctrl : "Theme payload"
Ctrl-->>Client : "JSON response"
Note over Blade,MW : "On page load"
Blade->>MW : "Render view"
MW->>Svc : "Get current theme"
Svc-->>MW : "Resolved theme"
MW-->>Blade : "Inject props"
Blade-->>Vue : "Initial HTML + props"
Vue->>Comp : "Initialize from props/localStorage"
Comp-->>Vue : "Apply CSS variables"
```

**Diagram sources**
- [settings.php](file://routes/settings.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [Setting.php](file://app/Models/Setting.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app.blade.php](file://resources/views/app.blade.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)

## Detailed Component Analysis

### ThemeSettingsController
Responsibilities:
- Provide endpoints to fetch available themes and update the active theme.
- Validate incoming payloads (theme identifiers, layout flags).
- Delegate persistence and normalization to ThemeService.
- Return structured JSON responses consumed by the frontend.

Typical operations:
- List themes: returns metadata and availability.
- Update theme: persists selected theme and related layout options.
- Reset to defaults: reverts to system defaults where applicable.

Error handling:
- Returns appropriate status codes for invalid inputs or unauthorized actions.
- Ensures idempotent updates and safe defaults.

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [settings.php](file://routes/settings.php)

### ThemeService
Responsibilities:
- Resolve the effective theme by merging:
  - Built-in theme definitions (from frontend registry or server-side constants).
  - User overrides stored in the Setting model.
  - System defaults and fallbacks.
- Normalize output to a stable shape consumed by the frontend.
- Persist changes atomically and handle conflicts gracefully.

Data flow:
- Read current user’s theme settings.
- Merge with defaults and any module-provided theme extensions.
- Validate color tokens and layout flags.
- Write back only changed fields.

Fallback strategy:
- If a requested theme is unavailable, falls back to a safe default.
- Missing palette tokens revert to neutral colors.

**Section sources**
- [ThemeService.php](file://app/Services/ThemeService.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### HandleAppearance Middleware
Responsibilities:
- Compute the current theme before rendering views.
- Inject theme data into Inertia responses so pages initialize instantly.
- Ensure consistency between server-rendered content and client state.

Integration points:
- Called during request lifecycle for all routes that require theme context.
- Works with Blade templates to pass initial props to the Vue app.

**Section sources**
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [app.blade.php](file://resources/views/app.blade.php)

### Frontend Integration: Vue.js Composables and CSS Custom Properties
Composables:
- useTheme:
  - Reads/writes theme keys and tokens.
  - Applies CSS custom properties to the document root.
  - Persists user choice in local storage for fast subsequent loads.
- useAppearance:
  - Provides higher-level APIs for mode toggles (light/dark), palette selection, and layout variants.
  - Coordinates with useTheme to keep tokens and UI state synchronized.
- usePlayerTheme:
  - Manages player-specific overrides while inheriting base palette from useTheme.

Data and utilities:
- themes-data.ts: Defines available themes, names, descriptions, and token sets.
- colorPalette.ts: Validates and transforms color tokens, ensuring accessibility constraints.

Application flow:
- On mount, the app initializes from Inertia props and local storage.
- Composables compute final tokens and set CSS variables immediately.
- Components reactively consume tokens via CSS variables.

```mermaid
flowchart TD
Start(["App Boot"]) --> LoadProps["Load Inertia Props<br/>and Local Storage"]
LoadProps --> ComputeTokens["Compute Final Tokens<br/>Merge Defaults + Overrides"]
ComputeTokens --> ApplyCSS["Apply CSS Custom Properties"]
ApplyCSS --> ReactiveUI["Components React to Variables"]
ReactiveUI --> End(["Ready"])
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

**Section sources**
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

### Pages and Components
- Appearance.vue: The settings page where users select themes and adjust layout options. It uses useAppearance and useTheme to update state and persist changes.
- AppearanceTabs.vue: A reusable component for tabbed appearance controls, delegating logic to composables.

User interactions:
- Selecting a theme triggers an update call to the backend and applies tokens locally.
- Layout toggles update persisted flags and refresh the UI accordingly.

**Section sources**
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [AppearanceTabs.vue](file://resources/js/components/AppearanceTabs.vue)

## Dependency Analysis
The theme system exhibits clear separation of concerns:
- Controllers depend on Services for business logic.
- Services depend on Models for persistence.
- Middleware depends on Services to prepare initial state.
- Frontend composables depend on theme data registries and utilities.

```mermaid
graph LR
Ctrl["ThemeSettingsController"] --> Svc["ThemeService"]
Svc --> Model["Setting"]
Model --> DB["Settings Table"]
MW["HandleAppearance"] --> Svc
Vue["Vue App"] --> CT["useTheme"]
Vue --> CA["useAppearance"]
Vue --> CP["usePlayerTheme"]
CT --> TD["themes-data.ts"]
CT --> CPa["colorPalette.ts"]
```

**Diagram sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [Setting.php](file://app/Models/Setting.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

**Section sources**
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [Setting.php](file://app/Models/Setting.php)
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

## Performance Considerations
- Minimize network calls:
  - Use Inertia props injected by middleware to avoid redundant GET requests on page load.
  - Debounce rapid theme switches if necessary to reduce write operations.
- Efficient token application:
  - Batch CSS variable updates to prevent layout thrashing.
  - Prefer CSS custom properties over inline styles for better caching and GPU acceleration.
- Fallbacks and defaults:
  - Precompute defaults server-side to avoid heavy client-side merges.
  - Cache theme payloads in local storage keyed by theme identifier.
- Asset management:
  - Lazy-load large theme assets (e.g., images) only when the theme is active.
  - Use versioned asset paths to leverage browser cache.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Theme not applied after login:
  - Verify middleware injection and ensure Inertia props include theme data.
  - Check local storage for stale entries and clear if needed.
- Colors look incorrect:
  - Validate tokens against accessibility constraints in colorPalette.ts.
  - Confirm CSS variables are set on the correct root element.
- Player theme mismatch:
  - Ensure usePlayerTheme inherits base palette and only overrides specific tokens.
- Persistence failures:
  - Inspect controller validation and service error handling.
  - Confirm database schema includes required columns for theme settings.

**Section sources**
- [HandleAppearance.php](file://app/Http/Middleware/HandleAppearance.php)
- [ThemeSettingsController.php](file://app/Http/Controllers/Admin/ThemeSettingsController.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

## Conclusion
The theme and appearance system combines a robust backend service with a reactive frontend layer. ThemeSettingsController and ThemeService centralize theme logic, while HandleAppearance ensures consistent initial state. Frontend composables provide a clean API for dynamic styling via CSS custom properties, enabling smooth theme switching and extensibility. By following the patterns outlined here, you can create custom themes, implement dynamic styling, and manage assets efficiently while maintaining performance and accessibility.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Creating a Custom Theme
Steps:
- Define a new theme entry in themes-data.ts with tokens and metadata.
- Optionally extend server-side defaults to recognize the new theme.
- Use Appearance.vue to select the theme and verify persistence.
- Validate tokens using colorPalette.ts to ensure contrast and accessibility.

**Section sources**
- [themes-data.ts](file://resources/js/lib/themes-data.ts)
- [Appearance.vue](file://resources/js/pages/settings/Appearance.vue)
- [colorPalette.ts](file://resources/js/lib/colorPalette.ts)

### Implementing Dynamic Styling
Guidelines:
- Use CSS custom properties for all theme-driven values.
- Leverage useTheme to update variables reactively.
- Avoid recalculating expensive styles; prefer CSS transitions and animations.

**Section sources**
- [useTheme.ts](file://resources/js/composables/useTheme.ts)

### Managing Theme Assets
Recommendations:
- Store theme-specific assets under a dedicated directory.
- Reference assets via versioned URLs to benefit from caching.
- Lazy-load heavy assets when the theme becomes active.

[No sources needed since this section provides general guidance]