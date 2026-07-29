# Progressive Web App Configuration

<cite>
**Referenced Files in This Document**
- [public/sw.js](file://public/sw.js)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)
- [routes/web.php](file://routes/web.php)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)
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
This document explains how the application implements and manages Progressive Web App (PWA) capabilities, including offline support, push notifications, installation prompts, app manifest properties, service worker behavior, caching strategies, background sync, icons and splash screens, platform-specific behaviors for iOS and Android, testing procedures, debugging tools, deployment considerations, browser compatibility, security policies, and troubleshooting common issues. It is designed to be accessible to both developers and product owners while providing code-level references for implementation details.

## Project Structure
The PWA features are implemented across backend controllers, frontend views, JavaScript composables, Vue components, a service worker, and tests:

- Backend exposes endpoints for PWA settings and assets.
- Frontend integrates with the service worker and provides UI for install prompts and offline status.
- The service worker handles caching and offline fallbacks.
- Tests validate core PWA behaviors.

```mermaid
graph TB
subgraph "Server"
A["PwaController"]
B["Admin/PwaSettingsController"]
C["Routes (web.php)"]
end
subgraph "Frontend"
D["app.blade.php"]
E["usePwaInstall.ts"]
F["useNetworkStatus.ts"]
G["OfflineBanner.vue"]
end
subgraph "Service Worker"
H["sw.js"]
end
subgraph "Views"
I["offline.blade.php"]
end
subgraph "Tests"
J["PwaTest.php"]
end
C --> A
C --> B
D --> E
D --> F
D --> G
D --> H
H --> I
J --> A
J --> H
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [public/sw.js](file://public/sw.js)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

**Section sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [public/sw.js](file://public/sw.js)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

## Core Components
- Service Worker: Provides offline caching, network interception, and background tasks.
- PWA Controllers: Serve manifest, icons, and manage admin settings for PWA configuration.
- Frontend Integration: Composables and components handle install prompts, network status, and offline banners.
- Views: Blade templates render the main app and offline fallback page.
- Tests: Feature tests verify PWA endpoints and service worker registration.

Key responsibilities:
- Offline capabilities via cache-first and stale-while-revalidate strategies.
- Push notification readiness and permission handling on the client.
- Installation prompt orchestration using the beforeinstallprompt event.
- App manifest and icons served from backend endpoints.
- Platform-specific behaviors for iOS and Android.

**Section sources**
- [public/sw.js](file://public/sw.js)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

## Architecture Overview
The PWA architecture connects server-side configuration and asset delivery with client-side runtime behavior controlled by the service worker and Vue-based UI.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Routes as "Routes (web.php)"
participant PwaCtrl as "PwaController"
participant AdminCtrl as "Admin/PwaSettingsController"
participant SW as "Service Worker (sw.js)"
participant View as "app.blade.php"
participant OfflineView as "offline.blade.php"
Browser->>Routes : GET /manifest.json
Routes->>PwaCtrl : serveManifest()
PwaCtrl-->>Browser : JSON manifest
Browser->>Routes : GET /pwa/icons/{size}.png
Routes->>PwaCtrl : serveIcon(size)
PwaCtrl-->>Browser : PNG icon
Browser->>View : Load app
View->>SW : navigator.serviceWorker.register("/sw.js")
SW->>SW : Install & Activate
SW->>SW : Cache static assets
Browser->>SW : Network request
alt Online
SW-->>Browser : Fetch from network or cache
else Offline
SW-->>Browser : Return cached response or offline view
end
Note over Browser,SW : Push notifications handled by client APIs<br/>and optional server integration
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [public/sw.js](file://public/sw.js)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)

## Detailed Component Analysis

### Service Worker Implementation
Responsibilities:
- Register and activate the service worker during app load.
- Cache critical resources for offline access.
- Intercept fetch events to serve cached content when offline.
- Provide hooks for background sync and push notifications.

Caching strategies:
- Cache-first for static assets (HTML, CSS, JS).
- Stale-while-revalidate for API responses.
- Network-only for sensitive data.

Background sync:
- Queue offline actions and retry when connectivity returns.

Push notifications:
- Request user permission and subscribe to push channels.
- Handle push events and display notifications.

```mermaid
flowchart TD
Start(["Service Worker Installed"]) --> PreCache["Pre-cache essential assets"]
PreCache --> Activate["Activate SW"]
Activate --> FetchEvent{"Fetch Event?"}
FetchEvent --> |Yes| Strategy{"Strategy"}
Strategy --> |Static Assets| CacheFirst["Return from cache if available"]
Strategy --> |API Calls| StaleWhileRevalidate["Serve cached + revalidate in background"]
Strategy --> |Sensitive Data| NetworkOnly["Always use network"]
FetchEvent --> |No| BackgroundSync["Handle background sync queue"]
BackgroundSync --> Retry["Retry failed requests when online"]
CacheFirst --> End(["Respond to Client"])
StaleWhileRevalidate --> End
NetworkOnly --> End
Retry --> End
```

**Diagram sources**
- [public/sw.js](file://public/sw.js)

**Section sources**
- [public/sw.js](file://public/sw.js)

### PWA Settings Interface (Backend)
Admin endpoints expose PWA configuration management:
- Update manifest properties (name, description, theme colors).
- Manage icons and splash screen assets.
- Toggle offline mode and caching options.
- Configure push notification settings.

Controllers:
- Admin/PwaSettingsController: Handles update requests and validation.
- PwaController: Serves dynamic manifest and icons based on settings.

```mermaid
classDiagram
class PwaController {
+serveManifest()
+serveIcon(size)
}
class AdminPwaSettingsController {
+update(request)
+store(request)
}
class SettingsModel {
+get(key)
+set(key, value)
}
PwaController --> SettingsModel : "reads/writes"
AdminPwaSettingsController --> SettingsModel : "persists config"
```

**Diagram sources**
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)

**Section sources**
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)

### Frontend Integration: Install Prompts and Offline Status
Composables and components:
- usePwaInstall.ts: Listens for beforeinstallprompt, triggers install flow, and persists installation state.
- useNetworkStatus.ts: Tracks online/offline events and updates UI accordingly.
- OfflineBanner.vue: Displays an informative banner when offline.

```mermaid
sequenceDiagram
participant App as "app.blade.php"
participant Install as "usePwaInstall.ts"
participant Network as "useNetworkStatus.ts"
participant Banner as "OfflineBanner.vue"
participant SW as "sw.js"
App->>Install : Initialize install listener
Install->>Install : Capture beforeinstallprompt
Install-->>App : Show install button
App->>Network : Listen to online/offline
Network-->>Banner : Emit status change
Banner-->>App : Render offline banner
App->>SW : Register service worker
SW-->>App : Ready for caching and offline
```

**Diagram sources**
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [public/sw.js](file://public/sw.js)

**Section sources**
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [public/sw.js](file://public/sw.js)

### App Manifest and Icons
- Manifest properties: name, short_name, description, start_url, display, theme_color, background_color, icons, prefer_related_applications.
- Icons: Multiple sizes served via controller endpoint; ensure proper MIME types and caching headers.
- Splash screens: Configured through manifest display and theme/background colors; platform-specific meta tags may be added in the main view.

```mermaid
flowchart TD
ManifestReq["GET /manifest.json"] --> Controller["PwaController.serveManifest()"]
Controller --> Settings["Read PWA settings"]
Settings --> Build["Build manifest JSON"]
Build --> Response["Return JSON to browser"]
IconReq["GET /pwa/icons/{size}.png"] --> IconCtrl["PwaController.serveIcon(size)"]
IconCtrl --> Storage["Load icon from storage"]
Storage --> Response2["Return PNG with cache headers"]
```

**Diagram sources**
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)

**Section sources**
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)

### Platform-Specific Behaviors (iOS and Android)
- iOS: Add meta tags for apple-mobile-web-app-capable, apple-mobile-web-app-status-bar-style, apple-touch-icon links; configure viewport and theme color.
- Android: Ensure manifest includes appropriate icons and display modes; leverage beforeinstallprompt for native-like install experience.
- Cross-platform: Use responsive icons and adaptive layouts; test on both platforms for consistent behavior.

Implementation points:
- Main view includes platform-specific meta tags and link elements.
- Manifest values influence splash screen appearance.
- Service worker should not interfere with iOS Safari quirks.

**Section sources**
- [resources/views/app.blade.php](file://resources/views/app.blade.php)

### Offline Scenarios and Background Sync
- Offline fallback: Service worker intercepts requests and serves cached pages or a dedicated offline view.
- Background sync: Queues failed requests and retries when connectivity resumes.
- User feedback: Offline banner informs users about limited functionality.

```mermaid
flowchart TD
UserAction["User performs action offline"] --> Queue["Queue action in background sync"]
Queue --> Wait["Wait for online"]
Wait --> Retry["Retry queued actions"]
Retry --> Success{"Success?"}
Success --> |Yes| Complete["Complete action"]
Success --> |No| Notify["Notify user to retry"]
UserAction --> Fallback["Show offline banner"]
Fallback --> End(["End"])
Complete --> End
Notify --> End
```

**Diagram sources**
- [public/sw.js](file://public/sw.js)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)

**Section sources**
- [public/sw.js](file://public/sw.js)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)

### Push Notifications
- Permission handling: Prompt users for notification permissions; store consent state.
- Subscription: Subscribe to push channels and send subscription to server.
- Delivery: Server sends push payloads; client displays notifications.

Client-side flow:
- Check supported APIs.
- Request permission.
- Subscribe and persist subscription.
- Handle incoming push events.

**Section sources**
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [public/sw.js](file://public/sw.js)

## Dependency Analysis
The PWA feature set depends on routing, controllers, views, and frontend modules. The following diagram shows key dependencies:

```mermaid
graph TB
R["routes/web.php"] --> PC["PwaController"]
R --> APC["Admin/PwaSettingsController"]
V["app.blade.php"] --> SW["sw.js"]
V --> UI["usePwaInstall.ts"]
V --> Net["useNetworkStatus.ts"]
V --> Off["OfflineBanner.vue"]
T["PwaTest.php"] --> PC
T --> SW
```

**Diagram sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [public/sw.js](file://public/sw.js)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

**Section sources**
- [routes/web.php](file://routes/web.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [app/Http/Controllers/Admin/PwaSettingsController.php](file://app/Http/Controllers/Admin/PwaSettingsController.php)
- [resources/views/app.blade.php](file://resources/views/app.blade.php)
- [public/sw.js](file://public/sw.js)
- [resources/js/composables/usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [resources/js/composables/useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [resources/js/components/OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

## Performance Considerations
- Prefer cache-first for static assets to reduce latency.
- Use stale-while-revalidate for frequently changing data to balance freshness and speed.
- Minimize service worker scope and avoid heavy computations in the worker thread.
- Implement efficient icon and image formats (WebP/AVIF where supported).
- Monitor LCP, FID, CLS, and INP metrics; optimize resource loading order and sizes.
- Avoid caching sensitive or session-dependent responses.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Service worker not registering: Verify correct path and MIME type; check console errors and CSP policies.
- Offline fallback not showing: Ensure fetch event handlers return appropriate responses; confirm offline route exists.
- Icons not appearing: Validate sizes and paths; ensure controller serves correct MIME types and cache headers.
- Push notifications blocked: Confirm user permission granted; check subscription persistence and server delivery.
- iOS Safari quirks: Test meta tags and manifest display modes; avoid aggressive caching for iOS.

Debugging tools:
- Chrome DevTools Application tab for service worker inspection.
- Lighthouse for performance and PWA audits.
- Network throttling to simulate offline scenarios.
- Console logs in service worker for detailed tracing.

Security policies:
- Enforce HTTPS for all PWA features.
- Set strict Content Security Policy to allow service worker and related scripts.
- Validate and sanitize PWA settings inputs to prevent injection.

**Section sources**
- [public/sw.js](file://public/sw.js)
- [resources/views/offline.blade.php](file://resources/views/offline.blade.php)
- [app/Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)

## Conclusion
The application’s PWA implementation combines robust backend configuration, a well-structured service worker, and intuitive frontend integrations to deliver offline resilience, smooth installation experiences, and optimized performance. By adhering to best practices for caching, security, and cross-platform compatibility, the PWA provides a reliable and engaging experience across devices and browsers.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Testing Procedures
- Run feature tests to validate PWA endpoints and service worker registration.
- Use manual checks in multiple browsers to confirm install prompts and offline behavior.
- Perform Lighthouse audits to ensure PWA criteria are met.

**Section sources**
- [tests/Feature/PwaTest.php](file://tests/Feature/PwaTest.php)

### Deployment Considerations
- Ensure HTTPS is enabled globally.
- Configure CDN caching for static assets and icons.
- Version service worker and assets to force updates.
- Monitor error logs and performance metrics post-deployment.

[No sources needed since this section provides general guidance]