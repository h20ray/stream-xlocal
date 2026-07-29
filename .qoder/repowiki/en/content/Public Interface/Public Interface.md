# Public Interface

<cite>
**Referenced Files in This Document**
- [app.ts](file://resources/js/app.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [index.php](file://public/index.php)
- [web.php](file://routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [App.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [app.css](file://resources/css/app.css)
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
This document explains the public-facing interface of Stream XLocal, focusing on:
- Real-time radio player with audio playback engine, live metadata updates, and lyrics display
- Station discovery portal for browsing, search, and category navigation
- Song request system for submitting requests and tracking status
- Progressive Web App (PWA) capabilities including offline access, push notifications, and installable experience
- Responsive design using Tailwind CSS and mobile-first patterns
- Practical customization examples for player appearance, analytics integration, and device optimization
- Accessibility compliance, SEO optimization, and performance tuning for public traffic

## Project Structure
The public interface is a Vue 3 + Inertia.js application styled with Tailwind CSS. The frontend entry point bootstraps the app and layout, while dedicated pages and components implement the radio player, discovery, and song request features. Server-side routes expose APIs for metadata, lyrics, artwork, and song requests. A service worker enables PWA behavior.

```mermaid
graph TB
subgraph "Browser"
Entry["Entry Point<br/>resources/js/app.ts"]
Layout["Public Layout<br/>layouts/FrontLayout.vue"]
Player["Radio Player<br/>layouts/front/RadioPlayer.vue"]
Home["Home Page<br/>pages/front/Home.vue"]
Discover["Discovery Portal<br/>pages/front/Discover.vue"]
NowPlaying["Now Playing Card<br/>components/StationNowPlaying.vue"]
Requests["Song Request Panel<br/>components/SongRequestPanel.vue"]
Offline["Offline Banner<br/>components/OfflineBanner.vue"]
Composables["Composables<br/>usePlayerStore.ts, useNowPlaying.ts,<br/>useRadioSSE.ts, usePwaInstall.ts, useNetworkStatus.ts"]
end
subgraph "Server"
RoutesWeb["Web Routes<br/>routes/web.php"]
RadioFront["Radio Front Routes<br/>modules/Radio/Routes/front.php"]
RadioApi["Radio API Routes<br/>modules/Radio/Routes/api.php"]
Controllers["Controllers<br/>LyricsController.php, MetadataController.php,<br/>RadioController.php, SongRequestController.php,<br/>StationController.php, ArtworkProxyController.php"]
Blade["Blade Views<br/>resources/views/app.blade.php,<br/>resources/views/offline.blade.php"]
end
subgraph "PWA"
SW["Service Worker<br/>public/sw.js"]
end
Entry --> Layout
Layout --> Home
Layout --> Discover
Layout --> Player
Player --> NowPlaying
Player --> Composables
Discover --> Composables
Requests --> Composables
Offline --> Composables
Home --> RadioFront
Discover --> RadioFront
Player --> RadioFront
Player --> RadioApi
Requests --> RadioApi
NowPlaying --> RadioApi
Lyrics --> RadioApi
Artwork --> RadioApi
RadioFront --> Controllers
RadioApi --> Controllers
Entry --> Blade
SW --> Browser
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [web.php](file://routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [App.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [Home.vue](file://resources/js/pages/front/Home.vue)
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [sw.js](file://public/sw.js)
- [web.php](file://routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [App.blade.php](file://resources/views/app.blade.php)
- [offline.blade.php](file://resources/views/offline.blade.php)

## Core Components
- Real-time radio player: Audio playback engine, live metadata via server-sent events, and synchronized lyrics display.
- Discovery portal: Browse stations, search by name or genre, and navigate categories.
- Song request system: Submit requests and track their lifecycle.
- PWA: Installable app, background sync, and offline fallbacks.
- Responsive UI: Mobile-first design with Tailwind CSS utilities.

Key implementation touchpoints:
- Player state and media control are centralized in a store composable.
- Live updates are handled through an SSE composable.
- Lyrics and metadata endpoints are exposed via front controllers.
- Service worker provides caching and offline support.

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [sw.js](file://public/sw.js)

## Architecture Overview
The public interface follows a client-server architecture:
- Client: Vue 3 SPA with Inertia.js, Tailwind CSS, and custom composables for state, networking, and PWA.
- Server: Laravel backend exposing REST endpoints for station data, metadata, lyrics, artwork, and song requests.
- PWA: Service worker caches assets and API responses to enable offline experiences.

```mermaid
sequenceDiagram
participant User as "User"
participant UI as "RadioPlayer.vue"
participant Store as "usePlayerStore.ts"
participant SSE as "useRadioSSE.ts"
participant API as "Radio API Routes<br/>modules/Radio/Routes/api.php"
participant Ctl as "Controllers<br/>MetadataController.php, LyricsController.php"
participant SW as "Service Worker<br/>public/sw.js"
User->>UI : "Play station"
UI->>Store : "startPlayback(station)"
Store->>API : "GET /api/radio/metadata?station=..."
API-->>Store : "{title, artist, cover}"
Store->>UI : "update nowPlaying"
UI->>SSE : "connect to /api/radio/sse"
SSE-->>UI : "event : metadataUpdated"
UI->>Ctl : "GET /api/radio/lyrics?track=..."
Ctl-->>UI : "lyrics text"
Note over SW,UI : "SW caches static assets and optional API responses"
```

**Diagram sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [api.php](file://modules/Radio/Routes/api.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [sw.js](file://public/sw.js)

## Detailed Component Analysis

### Real-time Radio Player
The player orchestrates audio playback, metadata synchronization, and lyrics rendering. It uses a central store for playback state and an SSE connection for live updates.

```mermaid
classDiagram
class RadioPlayer {
+play()
+pause()
+seek(time)
+setVolume(level)
+toggleMute()
+selectStation(id)
}
class PlayerStore {
-audioElement
-isPlaying
-volume
-currentTime
-station
-nowPlaying
+startPlayback(station)
+stopPlayback()
+updateState(data)
}
class NowPlaying {
+title
+artist
+coverUrl
+refresh()
}
class LyricsDisplay {
+text
+syncWithTrack()
}
RadioPlayer --> PlayerStore : "controls"
RadioPlayer --> NowPlaying : "renders"
RadioPlayer --> LyricsDisplay : "renders"
```

**Diagram sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

**Section sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

#### Live Metadata and Lyrics Flow
```mermaid
sequenceDiagram
participant UI as "RadioPlayer.vue"
participant SSE as "useRadioSSE.ts"
participant Meta as "MetadataController.php"
participant Lyric as "LyricsController.php"
UI->>SSE : "subscribe to station stream"
SSE-->>UI : "metadataUpdated event"
UI->>Meta : "fetch current metadata"
Meta-->>UI : "{title, artist, cover}"
UI->>Lyric : "request lyrics for current track"
Lyric-->>UI : "lyrics payload"
UI-->>UI : "render updated title/artist/cover and lyrics"
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)

### Station Discovery Portal
The discovery page supports browsing, searching, and category navigation. It consumes station listing and filtering endpoints and renders results with responsive cards.

```mermaid
flowchart TD
Start(["Open Discovery"]) --> LoadStations["Load stations list"]
LoadStations --> Filter{"Apply filters?"}
Filter --> |Yes| Search["Search by name/genre"]
Filter --> |No| Render["Render grid/list"]
Search --> Apply["Apply category and keyword filters"]
Apply --> Render
Render --> Select["Select station"]
Select --> Play["Start playback via player"]
```

**Diagram sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [front.php](file://modules/Radio/Routes/front.php)

**Section sources**
- [Discover.vue](file://resources/js/pages/front/Discover.vue)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [front.php](file://modules/Radio/Routes/front.php)

### Song Request System
Listeners can submit song requests and track their status. The flow includes form submission, server validation, and real-time status updates.

```mermaid
sequenceDiagram
participant User as "Listener"
participant Panel as "SongRequestPanel.vue"
participant API as "SongRequestController.php"
participant SSE as "useRadioSSE.ts"
participant UI as "RadioPlayer.vue"
User->>Panel : "Submit request"
Panel->>API : "POST /api/radio/request"
API-->>Panel : "{id, status}"
Panel->>SSE : "listen for request events"
SSE-->>Panel : "requestStatusUpdated"
Panel-->>UI : "show toast/notification"
```

**Diagram sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Progressive Web App (PWA)
The app is installable, supports offline access, and can deliver push notifications. The service worker manages caching strategies and offline fallbacks.

```mermaid
flowchart TD
Init["App loads"] --> CheckSW["Check service worker registration"]
CheckSW --> CacheAssets["Cache static assets and key routes"]
CacheAssets --> InstallPrompt["Show install prompt if eligible"]
InstallPrompt --> Online{"Online?"}
Online --> |Yes| ServeLive["Serve live content"]
Online --> |No| Fallback["Serve cached pages and offline banner"]
Fallback --> Notify["Optional: show offline notification"]
```

**Diagram sources**
- [sw.js](file://public/sw.js)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)

**Section sources**
- [sw.js](file://public/sw.js)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [usePwaInstall.ts](file://resources/js/composables/usePwaInstall.ts)
- [useNetworkStatus.ts](file://resources/js/composables/useNetworkStatus.ts)

### Responsive Design and Theming
The UI is built with Tailwind CSS following mobile-first principles. Theme variables and color palettes are applied across components for consistent appearance.

```mermaid
graph LR
Tailwind["Tailwind CSS<br/>resources/css/app.css"] --> Utilities["Utility Classes"]
Utilities --> Components["Vue Components"]
Components --> Themes["Theme Variables<br/>ThemeService.php"]
Themes --> Appearance["Appearance Tabs<br/>AppearanceTabs.vue"]
```

**Diagram sources**
- [app.css](file://resources/css/app.css)
- [ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [app.css](file://resources/css/app.css)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Dependency Analysis
The public interface depends on:
- Frontend entry and layout for routing and SSR hydration
- Radio module routes and controllers for data and media endpoints
- Composables for shared logic (player state, SSE, PWA, network status)
- Service worker for caching and offline behavior

```mermaid
graph TB
Entry["resources/js/app.ts"] --> Layout["layouts/FrontLayout.vue"]
Layout --> Pages["pages/front/*"]
Pages --> Composables["composables/*"]
Composables --> API["modules/Radio/Routes/api.php"]
API --> Controllers["Front Controllers"]
Entry --> Blade["resources/views/app.blade.php"]
SW["public/sw.js"] --> Cache["Browser Cache"]
```

**Diagram sources**
- [app.ts](file://resources/js/app.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [api.php](file://modules/Radio/Routes/api.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [App.blade.php](file://resources/views/app.blade.php)
- [sw.js](file://public/sw.js)

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [api.php](file://modules/Radio/Routes/api.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [App.blade.php](file://resources/views/app.blade.php)
- [sw.js](file://public/sw.js)

## Performance Considerations
- Audio streaming: Use adaptive bitrate streams where available; preload minimal metadata; debounce seek operations.
- Metadata updates: Throttle SSE events and batch UI updates to avoid excessive re-renders.
- Lyrics fetching: Cache lyrics per track and invalidate on track change.
- Artwork: Proxy and cache images via controller; prefer lazy loading and responsive sizes.
- PWA caching: Strategically cache critical assets and API responses; implement stale-while-revalidate for non-critical data.
- Network resilience: Detect connectivity changes and gracefully degrade features when offline.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- No audio playback: Verify autoplay policies and user gesture requirements; ensure correct MIME types and CORS headers for streams.
- Stale metadata: Confirm SSE endpoint availability and reconnect logic; check server-side metadata refresh jobs.
- Missing lyrics: Validate track identifiers and provider availability; fall back to cached lyrics or hide lyrics panel.
- PWA not installing: Ensure HTTPS, valid manifest references, and service worker registration; verify install eligibility criteria.
- Offline errors: Inspect service worker cache keys and fallback routes; confirm offline banner visibility and graceful degradation.

**Section sources**
- [sw.js](file://public/sw.js)
- [OfflineBanner.vue](file://resources/js/components/OfflineBanner.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)

## Conclusion
Stream XLocal’s public interface delivers a robust, real-time radio experience with live metadata, lyrics, and a discoverable station catalog. Its PWA capabilities provide an installable, resilient experience, while Tailwind-based responsive design ensures usability across devices. By leveraging centralized state management, SSE-driven updates, and strategic caching, the system balances performance and reliability under public traffic conditions.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Customization Examples
- Customize player appearance:
  - Adjust theme variables and color tokens used by components.
  - Override component styles via Tailwind utility classes and theme configuration.
- Integrate external analytics:
  - Emit events from player actions (play, pause, seek) and request completions.
  - Send anonymized metrics to your analytics provider using lightweight HTTP calls.
- Optimize for different devices:
  - Use responsive breakpoints to adjust layouts and typography.
  - Reduce artwork resolution on smaller screens and defer heavy computations until interaction.

[No sources needed since this section provides general guidance]

### Accessibility Compliance
- Keyboard navigation: Ensure all interactive elements are focusable and operable via keyboard.
- Screen readers: Provide descriptive labels for controls, track info, and lyrics.
- Color contrast: Maintain sufficient contrast ratios for text and icons.
- Motion preferences: Respect reduced motion settings for transitions and animations.

[No sources needed since this section provides general guidance]

### SEO Optimization
- Semantic HTML: Use proper headings, lists, and landmarks.
- Meta tags: Configure titles, descriptions, and Open Graph tags via blade templates.
- Structured data: Add JSON-LD for radio stations and tracks where applicable.
- Sitemaps: Include public pages and station detail URLs.

[No sources needed since this section provides general guidance]