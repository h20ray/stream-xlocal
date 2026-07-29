# Song Request System

<cite>
**Referenced Files in This Document**
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [front.php](file://modules/Radio/Routes/front.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [radio.php](file://modules/Radio/Config/radio.php)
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
This document explains the song request system implemented in the Radio module. It covers:
- The user-facing request submission interface, including form validation, duplicate detection, and feedback
- The backend processing pipeline for request validation, queueing, and integration with streaming servers
- Real-time notifications when requested songs are played
- Request history tracking and analytics collection
- Customization examples (forms, approval workflows, external music database lookup)
- Rate limiting, spam protection, and moderation tools
- Database schema for request history and performance considerations for high traffic

## Project Structure
The song request feature is part of the Radio module and spans controllers, models, migrations, routes, frontend components, and real-time composable utilities.

```mermaid
graph TB
subgraph "Frontend"
SRP["SongRequestPanel.vue"]
URP["useRequestPlayedNotification.ts"]
SSE["useRadioSSE.ts"]
end
subgraph "Backend - Routes"
RF["front.php"]
end
subgraph "Backend - Controllers"
SRC["SongRequestController.php"]
FRC["Frontend RadioController.php"]
end
subgraph "Backend - Models & DB"
RSH["RadioSongHistory.php"]
MIG["create_song_history_table.php"]
RS["RadioStation.php"]
end
subgraph "Realtime Events"
TC["TrackChanged.php"]
MU["MetadataUpdated.php"]
end
SRP --> RF
RF --> SRC
SRC --> RSH
SRC --> RS
SRC --> TC
SRC --> MU
URP --> SSE
SSE --> FRC
```

**Diagram sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [front.php](file://modules/Radio/Routes/front.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

**Section sources**
- [front.php](file://modules/Radio/Routes/front.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)

## Core Components
- Frontend request panel component that renders the request form and displays status messages
- Backend controller handling request submission, validation, deduplication, persistence, and event emission
- History model and migration defining the persistent schema for requests
- Real-time notification composable to inform users when their requested track plays
- SSE composable used by the frontend to receive live updates from the server
- Route definitions exposing endpoints for request submission and related operations

Key responsibilities:
- Form validation and user feedback on the client side
- Duplicate detection before persisting a new request
- Emitting events when a request is created or when tracks change
- Persisting request records for history and analytics
- Broadcasting real-time updates to clients

**Section sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [front.php](file://modules/Radio/Routes/front.php)

## Architecture Overview
The request flow connects the UI to the backend and then to real-time channels.

```mermaid
sequenceDiagram
participant User as "User"
participant Panel as "SongRequestPanel.vue"
participant API as "front.php + SongRequestController.php"
participant Model as "RadioSongHistory.php"
participant Events as "TrackChanged / MetadataUpdated"
participant SSE as "useRadioSSE.ts"
participant Notify as "useRequestPlayedNotification.ts"
User->>Panel : Fill request form and submit
Panel->>API : POST /api/radio/request (example route)
API->>Model : Validate and persist request
API-->>Panel : JSON response with status
API->>Events : Emit TrackChanged/MetadataUpdated
Events-->>SSE : Server-Sent Events stream
SSE-->>Notify : Update listeners
Notify-->>User : Show "Your requested song is playing"
```

**Diagram sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [front.php](file://modules/Radio/Routes/front.php)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)

## Detailed Component Analysis

### Frontend Request Submission Interface
- Renders a form with fields such as requester name, song title, artist, and optional notes
- Performs client-side validation (required fields, length limits, format checks)
- Displays inline errors and success/toast notifications
- Submits via AJAX to the backend endpoint defined in routes
- Integrates with real-time updates to reflect queue state changes

Customization tips:
- Add extra fields by extending the form template and payload shape
- Adjust validation rules in the component’s script section
- Localize labels and error messages using the existing i18n setup

**Section sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [front.php](file://modules/Radio/Routes/front.php)

### Backend Processing Pipeline
Responsibilities:
- Accepts request payloads and validates them against business rules
- Detects duplicates based on current active station and recent submissions
- Persists the request into the history table
- Emits events to trigger downstream updates (e.g., metadata or track change)
- Returns structured responses for UI feedback

Queue management and streaming integration:
- For immediate playback, the controller can emit events consumed by providers
- Providers integrate with streaming servers (Icecast/Shoutcast/AzuraCast/Manual) to enqueue or play the track
- Queue ordering and concurrency are handled by provider implementations and underlying streaming APIs

Rate limiting and abuse prevention:
- Apply per-user and global rate limits at the controller or middleware layer
- Enforce cooldown periods between submissions
- Sanitize inputs and enforce maximum lengths

Approval workflow:
- Introduce an approval state in the request record
- Admin endpoints to approve/reject pending requests
- Only approved requests proceed to queue/playback

External music database integration:
- Provide a search endpoint to auto-fill song details using services like Spotify/Last.fm
- Cache results to reduce external calls and improve responsiveness

**Section sources**
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)

### Real-Time Notification System
- Clients subscribe to server-sent events using the SSE composable
- When a requested song starts playing, the server emits an event containing track identifiers
- The notification composable matches the event to the user’s pending requests and shows a toast or banner

Implementation notes:
- Ensure the SSE endpoint is configured and accessible
- Handle connection drops and reconnection logic in the composable
- Debounce repeated notifications for the same track

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)

### Request History Tracking and Analytics
- Each request is persisted with metadata such as requester identity, station, timestamp, and status
- History supports filtering by station, time range, and status
- Aggregations enable analytics on popular requests and user engagement metrics

Operational usage:
- Admin dashboards can list recent requests and filter by popularity
- Export historical data for reporting and insights

**Section sources**
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)

### Moderation Tools and Administration
- Admin endpoints to review, approve, reject, or delete requests
- Ability to view request logs and audit trails
- Configuration controls for request behavior (enabled/disabled, max concurrent, cooldown)

Configuration points:
- Feature toggles and defaults in module configuration
- Settings managed through admin controllers

**Section sources**
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Dependency Analysis
High-level dependencies among key files:

```mermaid
graph LR
SRC["SongRequestController.php"] --> RSH["RadioSongHistory.php"]
SRC --> RS["RadioStation.php"]
SRC --> TC["TrackChanged.php"]
SRC --> MU["MetadataUpdated.php"]
RF["front.php"] --> SRC
SRP["SongRequestPanel.vue"] --> RF
URP["useRequestPlayedNotification.ts"] --> SSE["useRadioSSE.ts"]
SSE --> FRC["Frontend RadioController.php"]
```

**Diagram sources**
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [MetadataUpdated.php](file://modules/Radio/Events/MetadataUpdated.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

**Section sources**
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [front.php](file://modules/Radio/Routes/front.php)
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [Frontend RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)

## Performance Considerations
- Deduplicate requests efficiently using indexed lookups on station and recent timestamps
- Use database indexes on frequently filtered columns (station_id, created_at, status)
- Batch write operations where possible and avoid N+1 queries in history listings
- Cache hot aggregates (e.g., top requested tracks) with short TTLs
- Offload heavy tasks (external lookups, artwork fetching) to background jobs
- Tune SSE connections and debounce client-side updates to reduce overhead
- Apply rate limiting and input sanitization to protect against abuse

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Requests not appearing in history: verify persistence path and database connectivity
- Real-time notifications not firing: check SSE endpoint availability and browser support
- Duplicate submissions: ensure deduplication logic runs before insert and consider idempotency keys
- Rate limit errors: adjust thresholds and confirm middleware is applied to request routes
- External lookup failures: validate API credentials and implement fallbacks with retries

**Section sources**
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [useRequestPlayedNotification.ts](file://resources/js/composables/useRequestPlayedNotification.ts)

## Conclusion
The song request system integrates a robust frontend form with a validated backend pipeline, real-time notifications, and comprehensive history/analytics. With configurable moderation, rate limiting, and extensibility for external integrations, it scales well for high-traffic environments while maintaining a responsive user experience.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Database Schema: Request History
The request history is stored in a dedicated table with fields capturing requester context, target station, content, and lifecycle state.

```mermaid
erDiagram
RADIO_SONG_HISTORY {
bigint id PK
bigint station_id FK
string requester_name
string song_title
string artist_name
text notes
enum status
datetime submitted_at
datetime played_at
json metadata
}
RADIO_STATION {
bigint id PK
string name
string url
}
RADIO_STATION ||--o{ RADIO_SONG_HISTORY : "has many"
```

**Diagram sources**
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Practical Customization Examples
- Customize request forms: extend the Vue component to add fields and update the submission payload
- Implement approval workflows: introduce an approval state and admin endpoints to manage pending requests
- Integrate external music databases: add a search endpoint to fetch metadata and prefill the form

**Section sources**
- [SongRequestPanel.vue](file://resources/js/components/SongRequestPanel.vue)
- [SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [radio.php](file://modules/Radio/Config/radio.php)