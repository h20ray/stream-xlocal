# PWA Settings

<cite>
**Referenced Files in This Document**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [settings.php](file://routes/settings.php)
- [admin.php](file://routes/admin.php)
- [web.php](file://routes/web.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [PwaTest.php](file://tests/Feature/PwaTest.php)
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
This document explains how Progressive Web App (PWA) configuration is managed in the application, focusing on admin-side settings and frontend behavior. It covers:
- How PWA-specific settings are stored and served via the admin controller
- How the frontend consumes these settings to configure app icons, splash screens, manifest, and service worker behavior
- Practical guidance for configuring offline behavior, push notifications, installation prompts, updates, and performance optimization

The goal is to help administrators and developers understand the end-to-end flow from admin configuration to PWA runtime behavior.

## Project Structure
PWA-related code spans backend controllers, routes, views, a service worker, and frontend composables/components. The key areas include:
- Admin settings controller for PWA configuration
- Frontend controller serving PWA assets
- Service worker file
- Frontend composable for install prompts
- Blade templates that inject PWA metadata
- Routes exposing PWA endpoints
- Tests validating PWA behavior

```mermaid
graph TB
subgraph "Admin"
A["PwaSettingsController"]
R1["Routes: admin.php / settings.php"]
end
subgraph "Frontend"
B["PwaController"]
C["usePwaInstall.ts"]
D["OfflineBanner.vue"]
E["app.blade.php"]
F["offline.blade.php"]
end
subgraph "Runtime"
G["sw.js"]
end
subgraph "Data"
H["Setting Model"]
I["Settings Migration"]
end
A --> R1
A --> H
H --> I
B --> E
B --> G
C --> E
D --> E
E --> G
```

**Diagram sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [sw.js](file://public/sw.js)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)

**Section sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [sw.js](file://public/sw.js)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)

## Core Components
- PwaSettingsController: Provides admin endpoints to read and update PWA settings such as app name, description, theme color, background color, display mode, icons, splash screen images, and service worker options.
- PwaController: Serves PWA assets and renders pages with dynamic PWA metadata based on current settings.
- usePwaInstall: Frontend composable that handles PWA install prompt events and user interactions.
- OfflineBanner: UI component that informs users when the app is offline and guides them to retry or continue using cached content.
- sw.js: Service worker that manages caching strategies, offline fallbacks, and optional push notification handling.
- Blade templates: Inject manifest links, meta tags, and other PWA-related head elements into the page.
- Settings model and migration: Persist PWA configuration values in the database.

Practical examples covered later in this document show how to:
- Configure app icons and splash screens
- Customize manifest properties
- Adjust service worker caching and offline behavior
- Implement push notifications
- Handle installation prompts and updates

**Section sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

## Architecture Overview
The PWA configuration architecture connects admin settings to frontend behavior through a clear separation of concerns:
- Admin writes PWA settings via the admin controller
- Settings are persisted in the database via the Setting model
- Frontend pages render PWA metadata and link to the manifest and service worker
- The service worker enforces caching and offline behavior
- The frontend composable manages install prompts and user actions

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant Controller as "PwaSettingsController"
participant DB as "Settings Table"
participant View as "Blade Templates"
participant FE as "Frontend (usePwaInstall)"
participant SW as "Service Worker"
Admin->>Controller : Update PWA settings
Controller->>DB : Save settings
DB-->>Controller : Acknowledged
Controller-->>Admin : Success response
Note over View,FE : On next page load
View->>View : Render PWA meta and manifest link
View-->>FE : Page with PWA metadata
FE->>SW : Register service worker
SW-->>FE : Ready (caching strategy active)
```

**Diagram sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
- [app.blade.php](file://resources/views/app.blade.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [sw.js](file://public/sw.js)

## Detailed Component Analysis

### PwaSettingsController
Responsibilities:
- Expose admin endpoints to retrieve current PWA settings
- Validate and persist updated PWA settings (icons, splash screens, manifest fields, service worker options)
- Return structured responses consumed by the admin UI

Key behaviors:
- Input validation for image uploads and manifest fields
- Atomic updates to avoid partial configuration states
- Responses suitable for Inertia/Vue-based admin interfaces

Operational notes:
- Ensure required icon sizes and formats are enforced
- Provide defaults for missing fields to guarantee valid manifest output
- Log configuration changes for auditability

**Section sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)

### PwaController
Responsibilities:
- Serve PWA assets (manifest, icons, splash images)
- Render pages with dynamic PWA metadata based on current settings
- Integrate with Blade templates to inject correct links and meta tags

Key behaviors:
- Dynamic generation of manifest JSON from settings
- Serving optimized asset URLs
- Ensuring consistent cache headers for PWA resources

**Section sources**
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app.blade.php](file://resources/views/app.blade.php)

### Frontend Install Composable (usePwaInstall)
Responsibilities:
- Listen for beforeinstallprompt events
- Present custom install prompts to users
- Track installation state and provide UI feedback

Key behaviors:
- Guard against repeated prompts
- Respect user choice and browser policies
- Emit events for analytics or UI updates

**Section sources**
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)

### Offline Banner (OfflineBanner.vue)
Responsibilities:
- Display an informative banner when the network is unavailable
- Allow users to retry loading or continue with cached content

Key behaviors:
- React to online/offline events
- Provide actionable buttons (retry, dismiss)
- Integrate with global network status if available

**Section sources**
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

### Service Worker (sw.js)
Responsibilities:
- Cache static assets and API responses according to configured strategy
- Provide offline fallback pages and assets
- Optionally handle push notifications and background sync

Key behaviors:
- Precache critical resources during install
- Apply cache-first or network-first strategies per resource type
- Invalidate caches on version updates

**Section sources**
- [sw.js](file://public/sw.js)

### Blade Templates
Responsibilities:
- Inject PWA meta tags, manifest link, theme colors, and other head elements
- Reference service worker registration script

Key behaviors:
- Dynamically set manifest URL and icons based on settings
- Ensure proper charset and viewport configurations

**Section sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)

### Settings Model and Migration
Responsibilities:
- Persist PWA configuration values in the database
- Provide schema for settings keys and values

Key behaviors:
- Define columns for setting keys, values, and timestamps
- Support flexible key-value storage for PWA features

**Section sources**
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

### Routes
Responsibilities:
- Map admin endpoints to PwaSettingsController methods
- Expose public PWA endpoints via PwaController

Key behaviors:
- Protect admin routes with middleware
- Serve PWA assets publicly without authentication

**Section sources**
- [admin.php](file://routes/admin.php)
- [settings.php](file://routes/settings.php)
- [web.php](file://routes/web.php)

## Dependency Analysis
The following diagram shows core dependencies between PWA components:

```mermaid
classDiagram
class PwaSettingsController {
+getSettings()
+updateSettings(request)
}
class PwaController {
+serveManifest()
+renderWithMeta()
}
class Setting {
+getKey()
+setValue(value)
}
class usePwaInstall {
+registerPrompt()
+handleInstall()
}
class OfflineBanner {
+showIfOffline()
+retryLoading()
}
class sw_js {
+install()
+fetch(event)
+push(event)
}
class BladeTemplates {
+injectMeta()
+linkManifest()
}
PwaSettingsController --> Setting : "reads/writes"
PwaController --> BladeTemplates : "renders"
BladeTemplates --> sw_js : "registers"
usePwaInstall --> sw_js : "interacts"
OfflineBanner --> sw_js : "relies on offline state"
```

**Diagram sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [Setting.php](file://app/Models/Setting.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)

**Section sources**
- [PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [Setting.php](file://app/Models/Setting.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)

## Performance Considerations
- Asset sizing: Use appropriately sized icons and compressed images to reduce payload.
- Caching strategy: Prefer cache-first for static assets; network-first for frequently changing data.
- Versioning: Increment service worker version or cache prefix to force updates after configuration changes.
- Precaching: Preload critical resources during install to improve first paint.
- Minimize main thread work: Offload heavy tasks to background threads where possible.
- Avoid unnecessary re-registrations: Only register the service worker once per session.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Manifest not loading: Verify routes serve the manifest and that Blade templates link it correctly.
- Icons not appearing: Ensure all required sizes are uploaded and referenced in the manifest.
- Offline fallback not working: Confirm service worker intercepts navigation requests and serves offline page.
- Push notifications not received: Check VAPID keys, permission prompts, and service worker push event handlers.
- Installation prompt not shown: Ensure HTTPS, valid manifest, and user interaction requirements are met.
- Stale cache after updates: Implement cache invalidation and version bumping in the service worker.

Validation references:
- End-to-end PWA tests can help verify behavior across browsers and devices.

**Section sources**
- [PwaTest.php](file://tests/Feature/PwaTest.php)
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)

## Conclusion
The PWA configuration system separates admin-driven settings from frontend runtime behavior, enabling flexible customization of icons, splash screens, manifest properties, and service worker behavior. By following the patterns outlined here, administrators can tailor PWA experiences while developers maintain robust offline support, efficient caching, and reliable update mechanisms.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Configuration Examples

- Configuring app icons and splash screens
  - Upload multiple icon sizes and set their references in the admin panel
  - Ensure manifest includes all required sizes for various platforms
  - Validate rendering on home screen and taskbar

- Customizing offline behavior
  - Choose cache-first for static assets and network-first for dynamic content
  - Provide meaningful offline fallback pages and messages
  - Enable retry mechanisms in the UI for failed requests

- Implementing push notifications
  - Generate and store VAPID keys securely
  - Prompt users for notification permissions early in the user journey
  - Handle push events in the service worker and display notifications

- Handling installation prompts
  - Capture beforeinstallprompt events and present a custom prompt
  - Respect user choices and avoid repeated prompts
  - Track installation metrics for analytics

- Managing updates
  - Increment service worker version or cache prefix on deployments
  - Notify users of new versions and allow manual refresh
  - Clear outdated caches after successful updates

- Performance optimization strategies
  - Precache critical resources during install
  - Use efficient compression and modern image formats
  - Debounce frequent network calls and batch updates

[No sources needed since this section provides general guidance]