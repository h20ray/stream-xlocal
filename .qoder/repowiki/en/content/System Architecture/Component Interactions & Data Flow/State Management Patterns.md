# State Management Patterns

<cite>
**Referenced Files in This Document**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)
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
This document explains state management patterns in Stream XLocal across both frontend and backend. It covers:
- Vue.js composables for reactive state (player, theme, user settings)
- Backend persistence via Eloquent models and configuration services
- Client-server synchronization strategies, conflict handling, and optimistic updates
- Performance considerations for large state objects, caching, and migration patterns during application updates

## Project Structure
State-related code is organized into:
- Frontend composables under resources/js/composables for reactive UI state and side effects
- Backend models and services under app/Models and app/Services for persistent configuration and theme resolution
- Inertia middleware to bridge server-provided initial state with the client

```mermaid
graph TB
subgraph "Frontend"
A["usePlayerStore.ts"]
B["useNowPlaying.ts"]
C["useTheme.ts"]
D["useAppearance.ts"]
E["usePlayerTheme.ts"]
F["useRadioSSE.ts"]
G["app.ts"]
end
subgraph "Backend"
H["Setting.php"]
I["ThemeService.php"]
J["HandleInertiaRequests.php"]
K["settings table migration"]
end
A --> B
C --> D
C --> E
F --> A
G --> A
G --> C
J --> H
J --> I
H --> K
```

**Diagram sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

## Core Components
- Player state composable: encapsulates playback controls, queue, and media metadata; integrates with real-time events for live updates.
- Now Playing composable: derives current track info and status from player state and event streams.
- Theme and appearance composables: manage global theme selection, color palette, and per-player theme overrides.
- SSE composable: subscribes to server-side events to keep player state consistent without polling.
- Inertia integration: bootstraps initial state on page load and ensures consistency between server and client.

Key responsibilities:
- Reactive state exposure via refs/computed
- Side-effect orchestration (network, storage, events)
- Conflict resolution and optimistic updates
- Persistence to local storage and server-backed settings

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)

## Architecture Overview
The system uses a layered approach:
- Composables own reactive state and coordinate side effects
- SSE keeps the client synchronized with server-driven updates
- Inertia provides initial state hydration and request/response lifecycle
- Eloquent Setting model persists user and system settings
- ThemeService centralizes theme resolution logic

```mermaid
sequenceDiagram
participant UI as "Vue Components"
participant Store as "usePlayerStore"
participant SSE as "useRadioSSE"
participant Inertia as "HandleInertiaRequests"
participant Model as "Setting"
participant Service as "ThemeService"
UI->>Store : "Update playback state"
Store-->>UI : "Reactive updates"
Store->>SSE : "Subscribe to events"
SSE-->>Store : "Server events (track change, status)"
Store->>Store : "Resolve conflicts / merge"
UI->>Inertia : "Persist settings (PUT/PATCH)"
Inertia->>Model : "Save to DB"
Inertia->>Service : "Resolve effective theme"
Service-->>Inertia : "Resolved theme config"
Inertia-->>UI : "Hydrated state on next render"
```

**Diagram sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Detailed Component Analysis

### Player State Composable (usePlayerStore)
Responsibilities:
- Maintain playback state (playing/paused, volume, mute, shuffle/repeat)
- Manage queue and current track metadata
- Apply optimistic updates before server confirmation
- Merge incoming SSE events with local state while avoiding race conditions

Optimistic update flow:
```mermaid
flowchart TD
Start(["Action Triggered"]) --> Optimistic["Apply Local Change Immediately"]
Optimistic --> Request["Send Async Request to Server"]
Request --> Success{"Server OK?"}
Success --> |Yes| Confirm["Keep Optimistic State"]
Success --> |No| Revert["Revert to Previous State"]
Confirm --> End(["Done"])
Revert --> End
```

Conflict handling:
- Use version stamps or timestamps when available
- Prefer server authority for critical fields (e.g., play position)
- Debounce rapid changes to reduce network churn

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)

### Now Playing Composable (useNowPlaying)
Responsibilities:
- Derive current track display data from player store
- React to metadata updates and status changes
- Provide computed properties for UI bindings

Integration points:
- Subscribes to player state changes
- Consumes SSE events to refresh metadata instantly

**Section sources**
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Theme and Appearance Composables (useTheme, useAppearance, usePlayerTheme)
Responsibilities:
- Global theme selection and persistence
- Per-player theme overrides
- Color palette derivation and CSS variable injection

Persistence strategy:
- Persist user preferences to local storage
- Sync with server settings via Inertia requests
- Resolve effective theme using ThemeService

**Section sources**
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [ThemeService.php](file://app/Services/ThemeService.php)

### Real-time Synchronization (useRadioSSE)
Responsibilities:
- Establish and maintain SSE connection
- Dispatch typed events to subscribers
- Handle reconnection and error scenarios

Event-driven updates:
- Track changes, status transitions, and metadata refreshes
- Coalesce frequent events to avoid excessive reactivity

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)

### Inertia Integration (app.ts, HandleInertiaRequests)
Responsibilities:
- Bootstrap initial state for composables
- Inject server-resolved theme and settings into pages
- Ensure consistent state after navigation

Hydration pattern:
- Read persisted local state
- Merge with server-provided defaults
- Validate and normalize before exposing to components

**Section sources**
- [app.ts](file://resources/js/app.ts)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)

### Backend State Persistence (Setting Model and Migration)
Responsibilities:
- Represent key-value settings in the database
- Provide typed accessors and mutators
- Support schema evolution through migrations

Migration highlights:
- Settings table structure and indexes
- Default values and constraints

**Section sources**
- [Setting.php](file://app/Models/Setting.php)
- [2026_07_15_033557_create_settings_table.php](file://database/migrations/2026_07_15_033557_create_settings_table.php)

## Dependency Analysis
Composables depend on each other and external systems:
- usePlayerStore depends on useRadioSSE for live updates
- useNowPlaying depends on usePlayerStore for derived state
- Theme composables depend on ThemeService for server-side resolution
- Inertia middleware bridges server state to client initialization

```mermaid
graph LR
usePlayerStore["usePlayerStore.ts"] --> useRadioSSE["useRadioSSE.ts"]
useNowPlaying["useNowPlaying.ts"] --> usePlayerStore
useTheme["useTheme.ts"] --> useAppearance["useAppearance.ts"]
useTheme --> usePlayerTheme["usePlayerTheme.ts"]
app_ts["app.ts"] --> usePlayerStore
app_ts --> useTheme
HandleInertia["HandleInertiaRequests.php"] --> Setting["Setting.php"]
HandleInertia --> ThemeService["ThemeService.php"]
```

**Diagram sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

**Section sources**
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)
- [useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [useTheme.ts](file://resources/js/composables/useTheme.ts)
- [useAppearance.ts](file://resources/js/composables/useAppearance.ts)
- [usePlayerTheme.ts](file://resources/js/composables/usePlayerTheme.ts)
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [app.ts](file://resources/js/app.ts)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Setting.php](file://app/Models/Setting.php)
- [ThemeService.php](file://app/Services/ThemeService.php)

## Performance Considerations
- Large state objects:
  - Split state into focused composables to minimize re-renders
  - Use computed properties for derived data
  - Avoid deep reactivity on large payloads; prefer shallow refs where appropriate
- Caching strategies:
  - Cache resolved themes and settings locally and on the server
  - Deduplicate SSE events and debounce high-frequency updates
  - Use HTTP caching headers for static assets and non-sensitive endpoints
- Optimistic updates:
  - Apply immediate UI changes and revert on failure
  - Batch writes to reduce network overhead
- Memory management:
  - Clean up SSE listeners and timers on component unmount
  - Release references to large objects when no longer needed

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- State desync between client and server:
  - Verify SSE subscription health and reconnection logic
  - Ensure Inertia middleware injects correct initial state
  - Implement conflict resolution with server authority for critical fields
- Theme not applying:
  - Check ThemeService resolution order and fallbacks
  - Validate CSS variables and class toggles
- Player state resets unexpectedly:
  - Inspect optimistic update rollback paths
  - Confirm event ordering and deduplication

**Section sources**
- [useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [ThemeService.php](file://app/Services/ThemeService.php)
- [usePlayerStore.ts](file://resources/js/composables/usePlayerStore.ts)

## Conclusion
Stream XLocal employs a clear separation of concerns for state management:
- Frontend composables provide reactive, modular state with strong side-effect orchestration
- Backend persistence via Eloquent and services ensures reliable, scalable storage
- SSE and Inertia enable efficient synchronization and consistent initialization
Adopting optimistic updates, robust conflict resolution, and thoughtful caching yields a responsive and resilient user experience.

[No sources needed since this section summarizes without analyzing specific files]