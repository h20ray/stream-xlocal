# State Management & Status Tracking

<cite>
**Referenced Files in This Document**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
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
This document explains the station state management and status tracking system for the Radio module. It covers the RadioStation model’s state properties, lifecycle transitions, event-driven architecture, and how to listen to and react to station events. It also documents the state machine patterns used to manage station states (pending, active, inactive, error), business rules governing transitions, persistence considerations, event ordering, and troubleshooting strategies for state inconsistencies.

## Project Structure
The station state management spans models, actions, jobs, services, events, configuration, and database migrations within the Radio module:
- Model: RadioStation defines state fields and accessors/mutators.
- Actions: CreateStationAction, UpdateStationAction, DeleteStationAction orchestrate lifecycle operations and emit events.
- Jobs: HealthCheckJob and HealthCheckStationJob perform periodic health checks and update statuses.
- Services: HealthService and StationService encapsulate domain logic for health and station operations.
- Events: StationStatusChanged, StationCreated, StationUpdated, StationDeleted are fired at key moments.
- Config: radio.php holds state-related configuration.
- Migrations: 2026_07_15_150000_create_radio_tables.php defines the schema including status columns.

```mermaid
graph TB
subgraph "Radio Module"
Model["RadioStation Model"]
Actions["Actions<br/>Create/Update/Delete"]
Jobs["Jobs<br/>HealthCheck / HealthCheckStation"]
Services["Services<br/>HealthService / StationService"]
Events["Events<br/>StationStatusChanged / Created / Updated / Deleted"]
Config["Config<br/>radio.php"]
DB["DB Schema<br/>radio tables migration"]
end
Actions --> Model
Actions --> Events
Jobs --> Services
Services --> Model
Services --> Events
Model --> DB
Config --> Services
Config --> Jobs
```

**Diagram sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Core Components
- RadioStation model: Holds persistent state fields such as status, last_checked_at, and related metadata. Provides accessors/mutators for computed state and convenience methods for querying by status.
- Actions: Encapsulate create/update/delete workflows, validate inputs, persist changes, and fire corresponding events.
- Jobs: Schedule and execute health checks; update station status based on provider responses or timeouts.
- Services: Implement business rules for health evaluation and station lifecycle transitions.
- Events: Decouple side effects from core flows; listeners can react to status changes or CRUD operations.
- Configuration: Defines allowed states, transition rules, and thresholds (e.g., health check intervals).
- Database: Stores current status and timestamps to ensure durability and consistency across processes.

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Architecture Overview
The system follows an event-driven state machine pattern:
- State is persisted in the RadioStation model.
- Transitions are triggered by user actions (create/update/delete) and background jobs (health checks).
- Each transition updates the status field and emits a corresponding event.
- Listeners consume events to perform side effects (notifications, analytics, UI updates via SSE/WebSocket).

```mermaid
sequenceDiagram
participant Admin as "Admin Action"
participant Action as "CreateStationAction"
participant Model as "RadioStation"
participant Event as "StationCreated"
participant Listener as "Event Listener"
Admin->>Action : "Create station request"
Action->>Model : "Persist new station"
Model-->>Action : "Saved instance"
Action->>Event : "Fire StationCreated"
Event-->>Listener : "Deliver event payload"
Listener-->>Listener : "Side effects (e.g., index, cache)"
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

## Detailed Component Analysis

### RadioStation Model: State Properties and Accessors
- Persistent state fields include status and timestamps (e.g., last_checked_at).
- Accessors/mutators provide computed values and validation helpers.
- Query scopes allow filtering stations by status (e.g., active, pending, error).

```mermaid
classDiagram
class RadioStation {
+string status
+datetime last_checked_at
+getIsHealthy() bool
+setActive() void
+setError(message) void
+scopeByStatus(query, status)
}
```

**Diagram sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

### State Machine and Transition Rules
Allowed states typically include:
- pending: Initial state after creation or when awaiting first health check.
- active: Healthy and reachable per latest health check.
- inactive: Unhealthy or unreachable.
- error: Critical failure requiring attention.

Transition rules:
- pending -> active: On successful health check.
- active -> inactive: On failed health check or timeout.
- inactive -> active: After recovery confirmed by health check.
- any -> error: On unrecoverable errors during health checks or provider failures.
- pending -> error: If initial validation fails.

```mermaid
stateDiagram-v2
[*] --> pending
pending --> active : "health ok"
pending --> error : "validation fail"
active --> inactive : "health fail"
inactive --> active : "health ok"
active --> error : "critical failure"
inactive --> error : "critical failure"
error --> pending : "manual reset"
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [radio.php](file://modules/Radio/Config/radio.php)

### Event System: When and What Data
- StationCreated: Fired after a station is successfully created. Payload includes the full station record and initial status.
- StationUpdated: Fired after a station is updated (metadata, settings). Payload includes changed attributes and previous state snapshot if applicable.
- StationDeleted: Fired after deletion. Payload includes the deleted station identifier and final status.
- StationStatusChanged: Fired whenever status transitions occur. Payload includes station id, old status, new status, reason, and timestamp.

Listeners can subscribe to these events to:
- Update search indexes or caches.
- Send notifications (e.g., offline alerts).
- Emit real-time updates via SSE/WebSockets.
- Record audit logs.

```mermaid
sequenceDiagram
participant Service as "HealthService"
participant Model as "RadioStation"
participant Event as "StationStatusChanged"
participant Listener as "Notification Listener"
Service->>Model : "updateStatus(newStatus, reason)"
Model->>Event : "fire with {id, old_status, new_status, reason}"
Event-->>Listener : "deliver payload"
Listener-->>Listener : "send notification / log"
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

**Section sources**
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

### Actions: Lifecycle Operations and Event Emission
- CreateStationAction: Validates input, persists station, sets initial status (pending), fires StationCreated.
- UpdateStationAction: Applies changes, recalculates derived state if needed, fires StationUpdated.
- DeleteStationAction: Removes station, ensures cleanup, fires StationDeleted.

```mermaid
flowchart TD
Start(["Action Entry"]) --> Validate["Validate Input"]
Validate --> Persist["Persist Model"]
Persist --> SetInitial["Set Initial Status"]
SetInitial --> FireEvent["Fire Lifecycle Event"]
FireEvent --> End(["Action Exit"])
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)

### Jobs and Services: Background Health Checks
- HealthCheckJob: Schedules periodic checks across all stations or specific ones.
- HealthCheckStationJob: Executes a single station’s health check using HealthService.
- HealthService: Implements business rules to determine healthy/inactive/error states based on provider responses and thresholds.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant Job as "HealthCheckJob"
participant Worker as "Queue Worker"
participant Service as "HealthService"
participant Model as "RadioStation"
participant Event as "StationStatusChanged"
Scheduler->>Job : "dispatch"
Job->>Worker : "queue job"
Worker->>Service : "run health checks"
Service->>Model : "update status"
Model->>Event : "fire status change"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Practical Examples

#### Listening to Station Events
- Subscribe to StationStatusChanged to trigger notifications or UI updates.
- Use StationCreated to initialize downstream resources (indexes, caches).
- React to StationUpdated to refresh cached metadata.
- Handle StationDeleted to clean up references and archives.

Implementation guidance:
- Register listeners in the application’s event service provider.
- Ensure listeners are idempotent and handle partial failures gracefully.
- For high-throughput scenarios, dispatch listener work to queues.

**Section sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)

#### Implementing Custom State Transitions
- Extend HealthService to add custom rules (e.g., maintenance mode).
- Introduce new statuses only if required by business needs; update config and migration accordingly.
- Ensure transitions are atomic and accompanied by consistent event emission.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

#### Handling State Change Notifications
- Build a listener that sends emails or push notifications on critical transitions (e.g., active -> error).
- Include context in payloads: station id, old/new status, reason, timestamp.
- Debounce repeated notifications for flaky stations.

**Section sources**
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)

#### Querying Stations by Status
- Use model query scopes to filter by status (e.g., active, inactive, error).
- Combine with pagination and sorting for admin dashboards.
- Cache frequent queries where appropriate.

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Conceptual Overview
The event-driven state machine decouples state mutations from side effects, enabling scalable monitoring and responsive UIs. Health checks drive transitions deterministically, while actions expose explicit entry points for manual overrides.

```mermaid
flowchart TD
A["User/Admin Action"] --> B["Action Layer"]
B --> C["Model Persistence"]
C --> D["Event Emission"]
D --> E["Listeners / Queues"]
F["Scheduled Jobs"] --> G["HealthService"]
G --> C
G --> D
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Dependency Analysis
- Actions depend on the RadioStation model and event system.
- Jobs depend on HealthService and queue infrastructure.
- HealthService depends on configuration and external providers.
- Events are consumed by listeners registered in the application.

```mermaid
graph TB
Actions["Actions"] --> Model["RadioStation"]
Actions --> Events["Events"]
Jobs["Jobs"] --> Services["HealthService"]
Services --> Model
Services --> Config["Config radio.php"]
Model --> DB["DB Schema"]
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Performance Considerations
- Batch health checks to reduce provider load; use staggered scheduling.
- Cache frequently accessed station lists filtered by status.
- Offload heavy listener tasks to queues to avoid blocking main requests.
- Avoid redundant status updates; compare old vs new before emitting events.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Inconsistent status: Verify that HealthService transitions are atomic and that listeners do not mutate state directly.
- Missed events: Ensure event listeners are registered and queued workers are running.
- Stale health data: Check scheduler configuration and queue processing latency.
- Duplicate notifications: Implement deduplication or throttling in listeners.

Operational checks:
- Inspect last_checked_at timestamps to confirm recent health checks.
- Review event logs for StationStatusChanged entries around anomalies.
- Validate configuration thresholds in radio.php.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Conclusion
The station state management system combines a clear state machine with robust event-driven architecture. The RadioStation model persists state, actions initiate lifecycle changes, jobs enforce health-based transitions, and events enable decoupled side effects. Following the documented patterns ensures reliable status tracking, predictable transitions, and maintainable extensibility.