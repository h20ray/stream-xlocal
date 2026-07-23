# Progressive Web App

<cite>
**Referenced Files in This Document**
- [sw.js](file://public/sw.js)
- [app.blade.php](file://resources/views/app.blade.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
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
This document explains the Progressive Web App (PWA) implementation for the project, focusing on service worker configuration, app manifest integration, installation UX, offline capabilities, push notifications, security, and performance optimization. It provides practical guidance to implement caching strategies, background sync, and resilient user experiences across browsers.

## Project Structure
The PWA features are implemented across server-side Blade templates, a client-side service worker, and Vue composables that manage installation prompts and network status. Key locations include:
- Service worker script at the public root
- Blade views that inject PWA metadata and UI
- Composables handling install prompts and network state
- Feature tests validating PWA behavior

```mermaid
graph TB
subgraph "Server"
A["Blade Views<br/>app.blade.php"]
B["Blade Views<br/>install.blade.php"]
C["Blade Views<br/>offline.blade.php"]
D["Controller<br/>PwaController.php"]
end
subgraph "Client"
E["Service Worker<br/>public/sw.js"]
F["Composable<br/>usePwaInstall.ts"]
G["Composable<br/>useNetworkStatus.ts"]
H["Component<br/>OfflineBanner.vue"]
end
A --> E
A --> F
A --> G
B --> F
C --> H
D --> A
```

**Diagram sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

**Section sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [install.blade.php](file://resources/views/install.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [PwaController.php](file://app/Http/Controllers/PwaController.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

## Core Components
- Service Worker: Handles caching, background sync, and push events.
- App Manifest: Defines icons, theme colors, display mode, and installation preferences.
- Installation UX: Custom prompt via composable and Blade integration.
- Offline Handling: Network status detection, fallback UI, and cached assets.
- Push Notifications: Event listeners and message routing between page and service worker.

Key responsibilities:
- Cache static assets and API responses with appropriate strategies.
- Provide an installable experience with custom prompts.
- Show graceful degradation when offline.
- Support push notifications for important updates.

**Section sources**
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [app.blade.php](file://resources/views/app.blade.php)

## Architecture Overview
The PWA architecture integrates server-rendered pages with a client-side service worker and Vue components. The controller serves Blade templates that embed PWA metadata and scripts. The service worker intercepts requests to serve cached content and handles background tasks. The Vue layer manages installation prompts and offline indicators.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Server as "Laravel Server"
participant SW as "Service Worker"
participant Cache as "Cache Storage"
participant Page as "Vue App"
Browser->>Server : Request index.html
Server-->>Browser : HTML + PWA metadata
Browser->>SW : Register service worker
SW->>SW : Install event -> cache core assets
Browser->>Page : Load Vue app
Page->>SW : Check installability / request permissions
SW->>Cache : Fetch or cache resources
SW-->>Browser : Respond from cache/network
Browser->>SW : Background sync / push events
SW-->>Page : PostMessage updates
```

**Diagram sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)

## Detailed Component Analysis

### Service Worker Configuration
Responsibilities:
- Cache static assets (HTML, CSS, JS, images) using versioned URLs for efficient updates.
- Implement cache-first strategy for immutable assets and network-first for dynamic data.
- Handle background sync to queue actions when offline.
- Listen for push events and show notifications.

Implementation patterns:
- Use cache names per version to avoid stale content.
- Pre-cache critical runtime assets during install.
- Intercept fetch events to decide cache vs network.
- Route push payloads to notification APIs.

```mermaid
flowchart TD
Start(["Service Worker Installed"]) --> PreCache["Pre-cache core assets"]
PreCache --> FetchIntercept["Intercept fetch requests"]
FetchIntercept --> AssetType{"Static asset?"}
AssetType --> |Yes| CacheFirst["Return from cache if available<br/>else fetch and cache"]
AssetType --> |No| NetworkFirst["Fetch from network<br/>fallback to cache"]
NetworkFirst --> UpdateCache["Update cache on success"]
CacheFirst --> Return["Respond to request"]
UpdateCache --> Return
Return --> End(["Request complete"])
```

**Diagram sources**
- [sw.js](file://public/sw.js)

**Section sources**
- [sw.js](file://public/sw.js)

### App Manifest and Icons
The manifest defines:
- App name and short name
- Display mode (standalone, fullscreen, etc.)
- Theme and background colors
- Icons in multiple sizes for various devices
- Start URL and orientation preferences

Best practices:
- Include PNG/SVG icons at standard sizes (e.g., 192x192, 512x512).
- Set appropriate theme_color and background_color for splash screens.
- Configure start_url to ensure deep linking works after install.

Integration points:
- Link manifest in Blade templates.
- Ensure HTTPS and correct MIME type for manifest.

**Section sources**
- [app.blade.php](file://resources/views/app.blade.php)

### Installation Process and Custom Prompts
The installation flow:
- Detect beforeinstallprompt event.
- Present a custom prompt UI via Vue component or modal.
- Capture the deferred prompt and trigger it on user action.
- Handle post-install events to update UI state.

UX considerations:
- Prompt only once per session or based on user interaction.
- Provide clear value proposition for installing.
- Respect user choice and allow dismissal.

```mermaid
sequenceDiagram
participant User as "User"
participant Page as "Vue App"
participant SW as "Service Worker"
participant OS as "OS Installer"
SW-->>Page : beforeinstallprompt event
Page->>User : Show custom install prompt
User->>Page : Tap "Install"
Page->>SW : Trigger deferred prompt
SW->>OS : Request installation
OS-->>Page : Install result
Page->>Page : Update UI (installed state)
```

**Diagram sources**
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [install.blade.php](file://resources/views/install.blade.php)

**Section sources**
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [install.blade.php](file://resources/views/install.blade.php)

### Offline Capabilities and Graceful Degradation
Features:
- Network status detection via composable.
- Offline banner component to inform users.
- Cached assets and preloaded data for core flows.
- Fallback routes and views when offline.

Strategies:
- Cache-first for static assets.
- Stale-while-revalidate for frequently updated content.
- Queue mutations for background sync when offline.

```mermaid
flowchart TD
Init(["App Initialized"]) --> CheckNet["Check network status"]
CheckNet --> Online{"Online?"}
Online --> |Yes| NormalFlow["Normal operation"]
Online --> |No| ShowBanner["Show OfflineBanner"]
ShowBanner --> UseCache["Serve from cache"]
UseCache --> QueueOps["Queue pending operations"]
QueueOps --> SyncLater["Background sync when online"]
NormalFlow --> End(["App running"])
SyncLater --> End
```

**Diagram sources**
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [offline.blade.php](file://resources/views/offline.blade.php)

**Section sources**
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [offline.blade.php](file://resources/views/offline.blade.php)

### Push Notifications
Capabilities:
- Subscribe to push notifications with user permission.
- Handle push events in the service worker.
- Display notifications with actionable buttons.
- Route messages to the app via postMessage for in-app updates.

Security:
- Require HTTPS.
- Store subscription endpoints securely.
- Validate payload origins.

```mermaid
sequenceDiagram
participant User as "User"
participant Page as "Vue App"
participant SW as "Service Worker"
participant Server as "Push Provider"
User->>Page : Grant notification permission
Page->>SW : Create push subscription
SW->>Server : Register endpoint
Server-->>SW : Send push event
SW->>SW : Parse payload and show notification
SW-->>Page : PostMessage for in-app updates
```

**Diagram sources**
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)

**Section sources**
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)

## Dependency Analysis
The PWA components interact through well-defined boundaries:
- Blade templates provide metadata and entry points.
- Composables encapsulate browser APIs for installation and network status.
- The service worker operates independently but communicates via postMessage.
- Tests validate end-to-end behavior.

```mermaid
graph LR
Blade["Blade Views"] --> SW["Service Worker"]
Blade --> Composables["Vue Composables"]
Composables --> SW
SW --> Cache["Cache Storage"]
Tests["PwaTest.php"] --> Blade
Tests --> SW
```

**Diagram sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [PwaTest.php](file://tests/Feature/PwaTest.php)

**Section sources**
- [app.blade.php](file://resources/views/app.blade.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [PwaTest.php](file://tests/Feature/PwaTest.php)

## Performance Considerations
Optimization techniques:
- Lazy load heavy components and routes.
- Code split by feature to reduce initial bundle size.
- Prioritize critical resources (HTML, CSS, key fonts).
- Use HTTP/2 multiplexing and Brotli compression.
- Leverage browser caching with long-lived cache headers for immutable assets.
- Minimize main thread work; offload to service worker where possible.

Mobile-specific tips:
- Prefer SVG icons and responsive images.
- Avoid large inline styles; use external stylesheets.
- Defer non-critical JavaScript.
- Use preload/prefetch strategically for next navigation.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Service worker not updating: Clear cache storage and force reload; ensure versioned cache names.
- Install prompt not appearing: Verify HTTPS, manifest presence, and beforeinstallprompt handling.
- Notifications not showing: Check permission grants, push subscription validity, and payload format.
- Offline banner not displaying: Confirm network status listener and component rendering logic.
- Mixed content errors: Ensure all assets are served over HTTPS.

Validation:
- Run PWA tests to verify registration, caching, and installability.
- Inspect Application panel for service worker status and caches.
- Use Lighthouse for PWA audits.

**Section sources**
- [PwaTest.php](file://tests/Feature/PwaTest.php)
- [sw.js](file://public/sw.js)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)

## Conclusion
This PWA implementation combines a robust service worker, thoughtful installation UX, and resilient offline behavior. By applying strategic caching, background sync, and push notifications—alongside strong security and performance practices—the application delivers a native-like experience across devices and networks.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Security Considerations
- Enforce HTTPS for all endpoints and assets.
- Configure Content Security Policy to restrict resource loading and script execution.
- Securely store sensitive tokens and subscription endpoints.
- Validate and sanitize push payloads before processing.

[No sources needed since this section provides general guidance]

### Testing PWA Functionality
- Use Lighthouse to audit PWA criteria.
- Simulate offline conditions in DevTools.
- Verify install prompts on supported platforms.
- Test push notifications across browsers and devices.
- Execute feature tests to automate validation.

**Section sources**
- [PwaTest.php](file://tests/Feature/PwaTest.php)