# Real-time Data Flow

<cite>
**Referenced Files in This Document**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [Events/StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [Events/MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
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

## Introduction
This document explains Stream XLocal’s real-time data communication system for the radio player using Server-Sent Events (SSE). It covers how live updates are pushed from the backend to the frontend for:
- Radio player state and playback status
- Station status changes (online/offline, health)
- Track information updates (title, artist, artwork)

It also documents the SSE connection lifecycle, event broadcasting mechanisms, client-side event handling patterns, reconnection strategies, performance optimizations for high-frequency updates, error handling, fallbacks, and debugging approaches.

## Project Structure
The real-time radio features span both backend and frontend layers:
- Backend:
  - Controllers expose endpoints that emit SSE events or trigger jobs that publish events.
  - Jobs and services compute metadata and health, then broadcast events.
  - Events represent domain changes such as track changes and station status updates.
- Frontend:
  - A composable manages the SSE connection lifecycle and dispatches events.
  - Layouts and components subscribe to events and update UI state.

```mermaid
graph TB
subgraph "Backend"
C1["MetadataController"]
C2["RadioController"]
J1["FetchMetadataJob"]
S1["MetadataService"]
E1["TrackChanged"]
E2["StationStatusChanged"]
E3["MetadataUpdated"]
end
subgraph "Frontend"
F1["useRadioSSE"]
F2["FrontLayout"]
F3["RadioPlayer"]
F4["StationNowPlaying"]
end
C1 --> J1
J1 --> S1
S1 --> E1
S1 --> E2
S1 --> E3
C2 --> E2
F1 --> |connects to| C1
F1 --> |connects to| C2
F1 --> F2
F1 --> F3
F1 --> F4
```

**Diagram sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

**Section sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)

## Core Components
- useRadioSSE (frontend):
  - Manages SSE connection lifecycle, including connect, reconnect with backoff, and cleanup.
  - Normalizes incoming events into a consistent shape for consumers.
  - Exposes reactive state for current track, station status, and related metadata.
- FrontLayout (frontend):
  - Initializes the SSE composable at app entry for front pages.
  - Provides global access to real-time state via Vue context or stores.
- RadioPlayer (frontend):
  - Subscribes to track and status events to update playback UI and audio controls.
- StationNowPlaying (frontend):
  - Displays live track info and artwork based on SSE-driven state.
- MetadataController (backend):
  - Endpoint(s) that stream SSE events for metadata and track updates.
- RadioController (backend):
  - Endpoint(s) that stream SSE events for station status and health.
- FetchMetadataJob (backend):
  - Background job that computes metadata and triggers event broadcasts.
- MetadataService (backend):
  - Orchestrates metadata fetching and normalization before emitting events.
- Events (backend):
  - Domain events representing track changes, metadata updates, and station status changes.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)

## Architecture Overview
The SSE architecture connects backend event producers to frontend subscribers:

```mermaid
sequenceDiagram
participant FE as "Frontend<br/>useRadioSSE"
participant MC as "MetadataController"
participant RC as "RadioController"
participant JOB as "FetchMetadataJob"
participant SVC as "MetadataService"
participant EVT as "Events"
FE->>MC : "Open SSE stream"
FE->>RC : "Open SSE stream"
JOB->>SVC : "Compute metadata"
SVC-->>EVT : "Emit TrackChanged / MetadataUpdated"
RC-->>EVT : "Emit StationStatusChanged"
MC-->>FE : "Stream events over SSE"
RC-->>FE : "Stream events over SSE"
FE-->>FE : "Normalize and dispatch to components"
```

**Diagram sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Detailed Component Analysis

### SSE Connection Lifecycle (Frontend)
The SSE lifecycle is encapsulated in a composable that:
- Establishes an EventSource connection to backend endpoints.
- Handles open, message, and error events.
- Implements exponential backoff and jitter for reconnections.
- Cleans up listeners and aborts connections on navigation or unmount.

```mermaid
flowchart TD
Start(["Init"]) --> Connect["Connect to SSE endpoint"]
Connect --> Open{"Connection opened?"}
Open --> |No| Retry["Schedule retry with backoff"]
Retry --> Connect
Open --> |Yes| Listen["Listen for events"]
Listen --> Message{"Event received?"}
Message --> |Yes| Normalize["Normalize payload"]
Normalize --> Dispatch["Dispatch to subscribers"]
Message --> |No| Idle["Idle"]
Idle --> Listen
Listen --> Error{"Error occurred?"}
Error --> |Yes| Close["Close connection"]
Close --> Retry
Error --> |No| Listen
Dispatch --> End(["Ready"])
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Event Broadcasting Mechanisms (Backend)
- Track and metadata updates:
  - A background job fetches and normalizes metadata, then emits domain events.
  - The controller streams these events to connected clients via SSE.
- Station status updates:
  - Health checks and monitoring trigger status change events.
  - The controller streams status events to clients.

```mermaid
classDiagram
class MetadataController {
+streamMetadata()
}
class RadioController {
+streamStatus()
}
class FetchMetadataJob {
+handle()
}
class MetadataService {
+fetchAndNormalize()
}
class TrackChanged
class MetadataUpdated
class StationStatusChanged
MetadataController --> FetchMetadataJob : "dispatches"
FetchMetadataJob --> MetadataService : "uses"
MetadataService --> TrackChanged : "emits"
MetadataService --> MetadataUpdated : "emits"
RadioController --> StationStatusChanged : "emits"
```

**Diagram sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

**Section sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

### Client-Side Event Handling Patterns
- Global initialization:
  - The layout initializes the SSE composable once per session.
- Reactive subscriptions:
  - Player and now-playing components subscribe to normalized events.
- State updates:
  - Components reactively update UI elements like titles, artists, and artwork.

```mermaid
sequenceDiagram
participant L as "FrontLayout"
participant SSE as "useRadioSSE"
participant P as "RadioPlayer"
participant N as "StationNowPlaying"
L->>SSE : "Initialize SSE"
SSE-->>L : "Expose state and handlers"
SSE-->>P : "TrackChanged event"
SSE-->>N : "MetadataUpdated event"
P-->>P : "Update playback UI"
N-->>N : "Update title/artwork"
```

**Diagram sources**
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

**Section sources**
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

### Implementing Real-Time Features
- Connecting to SSE:
  - Use the composable to establish a single SSE connection and share it across components.
- Subscribing to events:
  - Subscribe to specific event types (track, metadata, status) and map them to local state.
- Updating UI:
  - Bind reactive state to UI elements for immediate feedback.

[No sources needed since this section provides general guidance]

### Managing Connection States
- States:
  - Connecting, Connected, Reconnecting, Disconnected.
- Transitions:
  - On open: mark Connected.
  - On error: schedule reconnect with backoff; mark Reconnecting.
  - On close: mark Disconnected until reconnect succeeds.

```mermaid
stateDiagram-v2
[*] --> Connecting
Connecting --> Connected : "open"
Connecting --> Reconnecting : "error"
Connected --> Reconnecting : "error"
Reconnecting --> Connected : "reconnect success"
Reconnecting --> Disconnected : "max retries exceeded"
Disconnected --> Connecting : "manual retry"
```

**Diagram sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Handling Reconnection Scenarios
- Backoff strategy:
  - Exponential backoff with jitter to avoid thundering herds.
- Max retries:
  - Cap retries and surface a user-visible offline indicator if exceeded.
- Cleanup:
  - Ensure EventSource is closed and listeners removed on unmount.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Optimizing Performance for High-Frequency Updates
- Debounce/throttle:
  - Throttle frequent metadata updates to reduce UI churn.
- Batched updates:
  - Coalesce multiple events into a single render cycle.
- Efficient rendering:
  - Use keyed lists and memoized computations for artwork and text.
- Minimal payloads:
  - Send only necessary fields in events; cache heavy assets separately.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

### Error Handling and Fallback Strategies
- Network errors:
  - Detect network failures and switch to polling fallback if SSE is unavailable.
- Server errors:
  - Handle non-200 responses by logging and attempting reconnect.
- Graceful degradation:
  - Show last known state and prompt users to refresh when needed.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Debugging Approaches
- Logging:
  - Log connection lifecycle events and payloads in development.
- Browser DevTools:
  - Inspect EventSource streams and network requests.
- Feature flags:
  - Toggle verbose logging and fallback modes during testing.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Dependency Analysis
The following diagram shows key dependencies between controllers, jobs, services, events, and frontend modules.

```mermaid
graph LR
MC["MetadataController"] --> JOB["FetchMetadataJob"]
JOB --> SVC["MetadataService"]
SVC --> E1["TrackChanged"]
SVC --> E2["MetadataUpdated"]
RC["RadioController"] --> E3["StationStatusChanged"]
FE_SSE["useRadioSSE"] --> MC
FE_SSE --> RC
FE_LAYOUT["FrontLayout"] --> FE_SSE
FE_PLAYER["RadioPlayer"] --> FE_SSE
FE_NOWPLAYING["StationNowPlaying"] --> FE_SSE
```

**Diagram sources**
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

**Section sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [FrontLayout.vue](file://resources/js/layouts/front/FrontLayout.vue)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [StationNowPlaying.vue](file://resources/js/components/StationNowPlaying.vue)

## Performance Considerations
- Prefer server-side throttling where possible to limit event frequency.
- Use efficient serialization formats and minimal payloads.
- Cache static assets (artwork) and reference them via URLs in events.
- Avoid unnecessary re-renders by leveraging fine-grained reactivity and computed properties.
- Monitor memory usage and ensure proper cleanup of listeners and connections.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Symptoms:
  - No updates after page load.
  - Frequent reconnect loops.
  - Stale track info displayed.
- Checks:
  - Verify SSE endpoints are reachable and returning correct content types.
  - Inspect browser console for EventSource errors and network failures.
  - Confirm backend jobs are running and events are emitted.
- Actions:
  - Enable verbose logging in development.
  - Switch to fallback polling temporarily to validate data availability.
  - Restart queues/jobs if backend is not processing events.

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

## Conclusion
Stream XLocal’s real-time radio experience relies on a clear separation of concerns: backend jobs and services produce domain events, controllers stream those events via SSE, and the frontend composable centralizes connection management while components consume normalized updates. By implementing robust reconnection, careful performance tuning, and thorough debugging practices, the system delivers reliable, low-latency updates for live radio playback and station status.