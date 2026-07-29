# Component Interactions & Data Flow

<cite>
**Referenced Files in This Document**
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [app.ts](file://resources/js/app.ts)
- [config/logging.php](file://config/logging.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)
</cite>

## Table of Contents
1. Introduction
2. Project Structure
3. Core Components
4. Architecture Overview
5. Detailed Component Analysis
6. Dependency Analysis
7. Performance Considerations
8. Troubleshooting Guide
9. Conclusion

## Introduction
This document explains how Stream XLocal processes HTTP requests and manages real-time data flow for the radio player. It covers routing to controllers, service-layer orchestration, model interactions, event-driven communication via Laravel events, and Server-Sent Events (SSE) for live updates. It also documents state management patterns on both backend services and frontend composables, along with error handling, logging, and debugging strategies across the pipeline.

## Project Structure
Stream XLocal follows a modular architecture:
- Routes are organized by domain (web, admin, front, api).
- The Radio module encapsulates all radio-related controllers, services, models, events, jobs, and resources.
- Frontend code is Vue 3 + TypeScript, using Inertia.js for server-rendered pages and SSR where applicable. Real-time updates use SSE via a dedicated composable.

```mermaid
graph TB
Client["Browser Client"] --> Router["Laravel Router<br/>routes/*.php"]
Router --> Controllers["Controllers<br/>Front/Admin/Public"]
Controllers --> Services["Services<br/>Station/Metadata/Health/ProviderManager"]
Services --> Models["Eloquent Models<br/>RadioStation/SongHistory/etc."]
Services --> Providers["External Providers<br/>AzuraCast/Icecast/Shoutcast/Manual"]
Services --> Events["Laravel Events<br/>TrackChanged/ListenersUpdated/StationStatusChanged"]
Events --> Queue["Queue Workers<br/>Jobs"]
Controllers --> SSE["SSE Endpoint<br/>/radio/sse"]
SSE --> Client
```

**Diagram sources**
- [web.php](file://routes/web.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

**Section sources**
- [web.php](file://routes/web.php)
- [admin.php](file://routes/admin.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [api.php](file://modules/Radio/Routes/api.php)

## Core Components
- Routing layer: Centralizes request entry points for web, admin, front, and API domains.
- Controllers: Handle HTTP requests, validate input, delegate to services, and return responses or Inertia views.
- Services: Encapsulate business logic for station management, metadata fetching, health checks, and provider orchestration.
- Models: Represent database entities for stations, song history, categories, collections, and analytics.
- Events: Decouple side effects like notifications, analytics, and background jobs from controller flows.
- SSE: Provides live updates to the frontend without polling.
- Frontend composables: Manage player state, SSE connections, and UI reactions.

Key responsibilities:
- Station lifecycle: create, update, discover, validate, delete.
- Metadata enrichment: fetch track info, lyrics, artwork.
- Health monitoring: periodic checks and status propagation.
- Provider abstraction: support multiple streaming backends.

**Section sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

## Architecture Overview
The application uses an event-driven, service-oriented design:
- Controllers receive HTTP requests and delegate to services.
- Services coordinate Eloquent models and external providers.
- Events broadcast state changes; listeners trigger jobs or push SSE messages.
- Frontend subscribes to SSE endpoints and updates reactive state via composables.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Router as "Laravel Router"
participant Controller as "StationController"
participant Service as "StationService"
participant Model as "RadioStation"
participant Event as "Laravel Events"
participant SSE as "SSE Endpoint"
participant Frontend as "useRadioSSE / useNowPlaying"
Browser->>Router : POST /stations
Router->>Controller : handleCreate()
Controller->>Service : createStation(data)
Service->>Model : save()
Model-->>Service : persisted entity
Service->>Event : dispatch StationCreated
Event-->>Controller : async side-effects
Controller-->>Browser : JSON response {station}
Note over SSE,Frontend : Live updates via SSE for status/metadata
```

**Diagram sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)

## Detailed Component Analysis

### HTTP Request Flow: Station Management
End-to-end flow for creating/updating a station:
- Route maps to a controller action.
- Controller validates input and calls StationService.
- Service persists via Eloquent and emits events.
- Background jobs may run discovery/validation tasks.
- SSE pushes status updates to the client.

```mermaid
sequenceDiagram
participant FE as "Frontend"
participant RT as "Route"
participant C as "StationController"
participant S as "StationService"
participant M as "RadioStation"
participant E as "Events"
participant Q as "Queue Jobs"
participant SSE as "SSE"
FE->>RT : PUT /stations/{id}
RT->>C : update(id, payload)
C->>S : updateStation(id, payload)
S->>M : find(id), update fields
M-->>S : updated model
S->>E : dispatch StationUpdated
E->>Q : enqueue ValidateStationJob/DiscoverStationJob
Q-->>E : job completes
E->>SSE : emit status/metadata updates
SSE-->>FE : stream events
```

**Diagram sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

**Section sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

### Audio Playback and Metadata Updates
Playback and metadata retrieval involve:
- Frontend initiates playback via RadioController or direct stream URL.
- MetadataController serves current track info.
- LyricsController provides lyrics when available.
- ArtworkProxyController proxies images from various sources.
- SSE streams track changes and listener counts.

```mermaid
sequenceDiagram
participant Player as "RadioPlayer.vue"
participant Store as "usePlayerStore"
participant SSE as "useRadioSSE"
participant Meta as "MetadataController"
participant Lyrics as "LyricsController"
participant Art as "ArtworkProxyController"
Player->>Store : play(stationId)
Store->>SSE : connect /radio/sse?station=...
SSE-->>Store : event : track_changed {track, artist, cover}
Store-->>Player : update UI
Player->>Meta : GET /metadata/current
Meta-->>Player : {title, artist, album, cover}
Player->>Lyrics : GET /lyrics/{station}/current
Lyrics-->>Player : {text, synced}
Player->>Art : GET /artwork/{url}
Art-->>Player : image bytes
```

**Diagram sources**
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [RadioPlayer.vue](file://resources/js/layouts/front/RadioPlayer.vue)

### Event-Driven Architecture
Laravel events decouple components:
- TrackChanged signals new track info.
- ListenersUpdated broadcasts active listener counts.
- StationStatusChanged reflects health or connectivity changes.
- Listeners can dispatch jobs (e.g., health checks, analytics) and push SSE messages.

```mermaid
classDiagram
class TrackChanged {
+stationId
+trackInfo
}
class ListenersUpdated {
+stationId
+count
}
class StationStatusChanged {
+stationId
+status
+details
}
class StationService {
+updateStation()
+emitEvents()
}
class ProviderManager {
+resolve(provider)
+fetchMetadata()
}
class HealthService {
+checkStation()
+publishStatus()
}
StationService --> TrackChanged : "dispatch"
StationService --> ListenersUpdated : "dispatch"
HealthService --> StationStatusChanged : "dispatch"
ProviderManager <.. StationService : "uses"
```

**Diagram sources**
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

**Section sources**
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [ListenersUpdated.php](file://modules/Radio/Events/ListenersUpdated.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### State Management Patterns
Backend:
- Services maintain transient state during operations and persist via models.
- Events propagate state changes asynchronously.
- HealthService tracks connectivity and publishes status events.

Frontend:
- usePlayerStore holds playback state (playing, volume, current track).
- useNowPlaying reacts to SSE events and updates UI.
- useRadioSSE manages SSE connection lifecycle and event parsing.

```mermaid
flowchart TD
Start(["Request Received"]) --> Validate["Validate Input"]
Validate --> Persist{"Persist Success?"}
Persist --> |Yes| EmitEvents["Dispatch Events"]
Persist --> |No| HandleError["Return Error Response"]
EmitEvents --> SSEPush["Push SSE Updates"]
SSEPush --> FrontendUpdate["Composables Update State"]
HandleError --> Log["Log Error"]
Log --> End(["Response Sent"])
FrontendUpdate --> End
```

**Diagram sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

## Dependency Analysis
Key dependencies and relationships:
- Controllers depend on services for business logic.
- Services depend on models and external providers.
- Events decouple side effects and enable queue-based processing.
- Frontend composables depend on SSE endpoints and store state reactively.

```mermaid
graph LR
Controllers["Controllers"] --> Services["Services"]
Services --> Models["Models"]
Services --> Providers["Providers"]
Services --> Events["Events"]
Events --> Queue["Queue"]
Controllers --> SSE["SSE"]
SSE --> Composables["Composables"]
Composables --> Store["Player Store"]
```

**Diagram sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)

**Section sources**
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)

## Performance Considerations
- Use queues for heavy tasks like metadata fetching, validation, and discovery to avoid blocking HTTP responses.
- Cache frequently accessed metadata and artwork to reduce external API calls.
- Optimize SSE payloads to minimize bandwidth and ensure timely updates.
- Implement pagination and selective field loading for large datasets.
- Monitor database queries and add indexes for station lookups and history queries.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
- Logging: Configure channels and log levels to capture errors and performance metrics.
- Debugging: Enable detailed logs for failed validations, provider timeouts, and SSE connection issues.
- SSE: Verify endpoint availability, CORS settings, and browser compatibility.
- Queue workers: Ensure workers are running and processing jobs related to station health and metadata.
- Database: Check migrations and seeders for missing tables or constraints.

**Section sources**
- [config/logging.php](file://config/logging.php)
- [AppServiceProvider.php](file://app/Providers/AppServiceProvider.php)

## Conclusion
Stream XLocal’s architecture emphasizes modularity, event-driven communication, and real-time updates. Controllers delegate to services, which interact with models and providers while emitting events for decoupled side effects. SSE enables live updates for the radio player, and frontend composables manage reactive state. Proper logging, queuing, and caching ensure robustness and performance.

[No sources needed since this section summarizes without analyzing specific files]