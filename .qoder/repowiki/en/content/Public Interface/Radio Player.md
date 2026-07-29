# Radio Player

<cite>
**Referenced Files in This Document**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [front.php](file://modules/Radio/Routes/front.php)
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
This document explains the real-time radio player component, focusing on:
- Audio playback engine using HTML5 Audio API with streaming support for Icecast, Shoutcast, and AzuraCast
- Live metadata updates via Server-Sent Events (SSE)
- Lyrics synchronization with time-based display and smooth transitions
- Player state management using Vue.js composables and reactive data binding
- Customization of appearance and controls
- Integration with external analytics services
- Error handling, connection retry logic, and mobile performance optimization
- Accessibility features including keyboard navigation, screen reader support, and ARIA attributes

## Project Structure
The radio player is implemented as a front-end layout component that integrates with backend controllers to provide live metadata, lyrics, and artwork proxies. The key files include:
- Frontend layout and player UI: RadioPlayer.vue
- Composables for state and SSE: useNowPlaying.ts, useRadioSSE.ts, usePlayerStore.ts
- Backend endpoints for metadata, lyrics, and artwork proxy: MetadataController.php, LyricsController.php, ArtworkProxyController.php
- Configuration and routes: radio.php, front.php

```mermaid
graph TB
subgraph "Frontend"
RP["RadioPlayer.vue"]
NP["useNowPlaying.ts"]
SSE["useRadioSSE.ts"]
PS["usePlayerStore.ts"]
FL["FrontLayout.vue"]
end
subgraph "Backend"
MC["MetadataController.php"]
LC["LyricsController.php"]
AC["ArtworkProxyController.php"]
CFG["radio.php"]
RT["front.php"]
end
RP --> NP
RP --> SSE
RP --> PS
NP --> MC
NP --> LC
NP --> AC
SSE --> MC
FL --> RP
RT --> MC
RT --> LC
RT --> AC
CFG --> MC
```

**Diagram sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [front.php](file://modules/Radio/Routes/front.php)

**Section sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [front.php](file://modules/Radio/Routes/front.php)

## Core Components
- RadioPlayer.vue: The main UI component that renders the player, binds audio events, manages play/pause/volume, and displays metadata and lyrics. It integrates with composables for state and SSE.
- useNowPlaying.ts: Encapsulates HTML5 Audio API usage, stream URL resolution, playback state, and error handling. Provides reactive properties for current track info and playback status.
- useRadioSSE.ts: Manages SSE connections to fetch live metadata updates from the server. Reconnects on disconnect and emits events for UI updates.
- usePlayerStore.ts: Centralized reactive store for player settings (volume, mute, theme), persisted across components.
- FrontLayout.vue: Hosts the RadioPlayer component within the front-end layout.
- MetadataController.php: Serves current station metadata and exposes an SSE endpoint for live updates.
- LyricsController.php: Provides lyrics data and timing information for synchronized display.
- ArtworkProxyController.php: Proxies artwork images to handle CORS and caching.
- radio.php: Configuration for radio module (stream protocols, defaults).
- front.php: Routes for frontend endpoints used by the player.

**Section sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [FrontLayout.vue](file://resources/js/layouts/FrontLayout.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [front.php](file://modules/Radio/Routes/front.php)

## Architecture Overview
The player architecture combines client-side playback and state management with server-side metadata and lyrics delivery.

```mermaid
sequenceDiagram
participant User as "User"
participant UI as "RadioPlayer.vue"
participant NP as "useNowPlaying.ts"
participant SSE as "useRadioSSE.ts"
participant MC as "MetadataController.php"
participant LC as "LyricsController.php"
participant AC as "ArtworkProxyController.php"
User->>UI : Click Play
UI->>NP : loadStream(url)
NP->>NP : Create HTML5 Audio instance
NP-->>UI : playing=true
SSE->>MC : Connect SSE /api/radio/metadata/sse
MC-->>SSE : Stream {title, artist, image}
SSE-->>UI : Emit metadata event
UI->>LC : Fetch lyrics + timings
LC-->>UI : Lyrics payload
UI->>AC : Request artwork via proxy
AC-->>UI : Image bytes
User->>UI : Pause/Seek/Voice Commands
UI->>NP : Control playback
NP-->>UI : Update state (time, duration, errors)
```

**Diagram sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

## Detailed Component Analysis

### Audio Playback Engine (HTML5 Audio API)
- Stream loading: Initializes an HTML5 Audio element with the station’s stream URL. Supports common streaming protocols (Icecast, Shoutcast, AzuraCast) based on configuration.
- Playback control: Exposes methods to play, pause, seek, set volume, and mute/unmute. Emits events for canplay, waiting, playing, error, ended.
- State tracking: Tracks buffering, duration (for VOD segments if applicable), and current time. For live streams, duration may be Infinity; time updates are driven by timeupdate events.
- Protocol handling: Uses protocol-specific headers or fallback URLs when necessary. Resolves stream endpoints via configuration and route helpers.

```mermaid
flowchart TD
Start(["Play Request"]) --> InitAudio["Initialize HTML5 Audio"]
InitAudio --> LoadURL["Set src to stream URL"]
LoadURL --> CanPlay{"Can play?"}
CanPlay --> |Yes| Play["audio.play()"]
CanPlay --> |No| Wait["Wait for canplay/canplaythrough"]
Wait --> Play
Play --> TrackEvents["Listen to timeupdate/error/waiting"]
TrackEvents --> UpdateUI["Update UI state"]
TrackEvents --> HandleError{"Error?"}
HandleError --> |Yes| Retry["Retry with backoff"]
HandleError --> |No| Continue["Continue playback"]
Retry --> UpdateUI
Continue --> End(["Playback Active"])
```

**Diagram sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

**Section sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [radio.php](file://modules/Radio/Config/radio.php)

### Live Metadata Updates (Server-Sent Events)
- SSE connection: Establishes a persistent EventSource to the metadata SSE endpoint. Handles open, message, and close events.
- Message parsing: Parses incoming JSON payloads containing title, artist, album art, and optional timestamps.
- Reconnection: Implements exponential backoff and jitter on reconnect attempts. Ensures only one active SSE connection at a time.
- UI integration: Emits events to update the player UI with current track info and artwork.

```mermaid
sequenceDiagram
participant SSE as "useRadioSSE.ts"
participant MC as "MetadataController.php"
participant UI as "RadioPlayer.vue"
SSE->>MC : GET /api/radio/metadata/sse
MC-->>SSE : text/event-stream
MC-->>SSE : event : metadata\n{track info}
SSE-->>UI : emit("metadata", payload)
UI->>UI : Update displayed title/artist/artwork
Note over SSE,MC : On network error, SSE reconnects with backoff
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

### Lyrics Synchronization
- Lyrics fetching: Retrieves lyrics and timing data from the lyrics controller. Supports LRC-like formats with timestamped lines.
- Time sync: Compares current playback time with lyric timestamps to highlight the active line. Smooth transitions are achieved via CSS transitions and debounced updates.
- Fallback behavior: If no timed lyrics are available, displays static lyrics or hides the panel.

```mermaid
flowchart TD
Start(["Timeupdate"]) --> GetLyrics["Get lyrics + timings"]
GetLyrics --> FindLine["Find line where currentTime >= start"]
FindLine --> Highlight["Highlight active line"]
Highlight --> Transition["Apply smooth transition"]
Transition --> NextTick["Next timeupdate"]
```

**Diagram sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

**Section sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

### Player State Management (Vue.js Composables)
- Reactive state: usePlayerStore.ts centralizes volume, mute, theme, and last played station. State persists across page reloads using local storage.
- Composition: useNowPlaying.ts consumes the store to apply volume/mute settings and expose playback methods. useRadioSSE.ts reacts to metadata changes to update UI.
- Data binding: RadioPlayer.vue binds to composable outputs via refs and computed values, ensuring consistent UI updates.

```mermaid
classDiagram
class PlayerStore {
+number volume
+boolean muted
+string theme
+string lastStation
+setVolume(v)
+toggleMute()
+persist()
}
class NowPlaying {
-audioElement : HTMLAudioElement
+loadStream(url)
+play()
+pause()
+seek(t)
+onEvent(callback)
}
class RadioSSE {
+connect()
+disconnect()
+onMetadata(callback)
}
PlayerStore <.. NowPlaying : "reads/writes"
RadioSSE ..> NowPlaying : "emits metadata"
```

**Diagram sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

### Customizing Appearance and Controls
- Theme integration: Use the player theme composable to adjust colors, typography, and layout variants. Bind theme tokens to CSS variables for dynamic updates.
- Custom controls: Wrap the playback methods exposed by the now-playing composable to build custom buttons (play/pause, skip, volume slider). Ensure all controls dispatch accessible events.
- Layout composition: Embed RadioPlayer.vue into your own layout or replace it with a minimal version that only binds to the composable APIs.

Practical examples:
- Add a custom “favorite” button that toggles a boolean flag and sends an analytics event.
- Implement a mini-player bar that shows current title and a compact play/pause toggle.
- Swap artwork styles (rounded vs square) based on theme selection.

[No sources needed since this section provides general guidance]

### Integrating with External Analytics Services
- Events to track: play, pause, seek, volume change, metadata update, error, reconnection.
- Implementation pattern: In RadioPlayer.vue or useNowPlaying.ts, call your analytics SDK whenever these events occur. Debounce frequent events like timeupdate to avoid excessive calls.
- Privacy considerations: Avoid sending personally identifiable information. Only send anonymized metrics such as station ID, track title, and user actions.

[No sources needed since this section provides general guidance]

### Accessibility Features
- Keyboard navigation: Ensure all interactive elements (play/pause, volume slider, lyrics toggle) are focusable and respond to Enter/Space and arrow keys.
- Screen reader support: Provide descriptive labels and roles. Announce state changes (e.g., “Now playing”, “Paused”) using aria-live regions.
- ARIA attributes: Use aria-label, aria-describedby, aria-expanded, aria-controls appropriately. For lyrics, mark the container as a region with role="log" or aria-live="polite".

[No sources needed since this section provides general guidance]

## Dependency Analysis
The player depends on backend endpoints for metadata, lyrics, and artwork. Routes are defined in the radio module’s front routes file and configured via the radio config.

```mermaid
graph LR
NP["useNowPlaying.ts"] --> MC["MetadataController.php"]
NP --> LC["LyricsController.php"]
NP --> AC["ArtworkProxyController.php"]
SSE["useRadioSSE.ts"] --> MC
RT["front.php"] --> MC
RT --> LC
RT --> AC
CFG["radio.php"] --> MC
```

**Diagram sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Performance Considerations
- Mobile optimization:
  - Prefer low-latency codecs and adaptive bitrate streams when available.
  - Throttle UI updates during seeking and buffering to reduce reflows.
  - Use requestIdleCallback or microtask batching for non-critical updates.
- Caching:
  - Cache artwork via the proxy controller with appropriate cache headers.
  - Debounce metadata updates to prevent excessive DOM writes.
- Memory management:
  - Dispose of Audio instances and SSE connections on component unmount.
  - Avoid retaining large lyric payloads; keep only visible lines in memory.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- No audio output:
  - Verify autoplay policy compliance; ensure user gesture triggers play().
  - Check browser console for media errors and network failures.
- Frequent buffering:
  - Inspect stream URL and protocol compatibility.
  - Enable progressive loading and consider switching to a more robust CDN-backed stream.
- Metadata not updating:
  - Confirm SSE endpoint availability and CORS settings.
  - Validate server-side event emission and client-side reconnection logic.
- Lyrics out of sync:
  - Ensure timestamps align with actual audio timing.
  - Debounce timeupdate handlers and normalize time precision.

**Section sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

## Conclusion
The radio player leverages HTML5 Audio API for robust streaming playback, SSE for live metadata, and Vue.js composables for clean state management. With thoughtful customization, analytics integration, accessibility, and performance optimizations, it delivers a reliable and engaging listening experience across devices.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### API Endpoints Reference
- Metadata SSE:
  - Endpoint: /api/radio/metadata/sse
  - Method: GET
  - Response: text/event-stream with JSON payloads for track info
- Lyrics:
  - Endpoint: /api/radio/lyrics/{stationId}
  - Method: GET
  - Response: JSON with lyrics and timing data
- Artwork Proxy:
  - Endpoint: /api/radio/artwork/{url}
  - Method: GET
  - Response: Image bytes with caching headers

**Section sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [front.php](file://modules/Radio/Routes/front.php)