# Station Lifecycle Management

<cite>
**Referenced Files in This Document**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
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
This document explains the station lifecycle management system, covering creation, updates, and deletion with state transitions and business rules. It documents the action classes pattern used for each operation (CreateStationAction, UpdateStationAction, DeleteStationAction), their validation, processing, and error handling logic. It also details the StationService methods that orchestrate these operations, including transaction management and data consistency patterns. Practical examples are provided for creating stations programmatically, updating configurations, handling soft deletes, and implementing custom lifecycle hooks. Common issues such as concurrent modifications, validation failures, and cleanup procedures are addressed.

## Project Structure
The station lifecycle is implemented within the Radio module:
- Actions encapsulate single responsibilities for create, update, delete, validate, profile building, discovery, and metadata refresh.
- Service coordinates actions, transactions, events, and side effects.
- Models represent persistent entities and relationships.
- HTTP Requests provide request-level validation before invoking service or actions.
- Controllers route requests to services/actions and return responses.
- Migrations define database schema and soft delete support.

```mermaid
graph TB
subgraph "Radio Module"
A["Actions<br/>CreateStationAction<br/>UpdateStationAction<br/>DeleteStationAction<br/>ValidateStationAction<br/>BuildStationProfileAction<br/>DiscoverStationAction<br/>RefreshMetadataAction"]
S["Services<br/>StationService"]
M["Models<br/>RadioStation"]
RQ["Requests<br/>CreateStationRequest<br/>UpdateStationRequest<br/>QuickEditStationRequest"]
C["Controllers<br/>Admin\\RadioController"]
E["Events<br/>StationCreated<br/>StationUpdated<br/>StationDeleted"]
DB["Migrations<br/>radio tables + soft deletes"]
end
C --> RQ
C --> S
S --> A
S --> M
S --> E
M --> DB
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Core Components
- Action classes implement a single responsibility per lifecycle step:
  - CreateStationAction: validates input, creates entity, persists, emits events, triggers side effects.
  - UpdateStationAction: loads existing entity, applies changes, validates updated state, persists, emits events.
  - DeleteStationAction: performs soft delete, cleans up related resources, emits events.
  - ValidateStationAction: runs cross-field and external validations (e.g., URL reachability).
  - BuildStationProfileAction: constructs derived profiles or caches.
  - DiscoverStationAction: discovers stations from remote sources.
  - RefreshMetadataAction: refreshes cached metadata asynchronously.
- StationService orchestrates actions, manages transactions, ensures data consistency, and publishes domain events.
- RadioStation model represents the station entity with relationships and soft delete behavior.
- Admin requests enforce request-level validation before reaching service/action layer.
- Events decouple side effects like notifications, analytics, and cache invalidation.

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)

## Architecture Overview
The lifecycle follows an action-per-operation pattern coordinated by a service. The controller delegates to the service; the service uses actions for specific tasks, wraps operations in transactions, and publishes events for side effects.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "Admin\\RadioController"
participant Request as "CreateStationRequest"
participant Service as "StationService"
participant Action as "CreateStationAction"
participant Model as "RadioStation"
participant Event as "StationCreated"
Client->>Controller : "POST /admin/stations"
Controller->>Request : "validate()"
Request-->>Controller : "validated data"
Controller->>Service : "createStation(data)"
Service->>Service : "beginTransaction()"
Service->>Action : "handle(data)"
Action->>Model : "create() and persist"
Model-->>Action : "persisted entity"
Action-->>Service : "entity"
Service->>Event : "dispatch(StationCreated)"
Service->>Service : "commitTransaction()"
Service-->>Controller : "station"
Controller-->>Client : "201 Created"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

## Detailed Component Analysis

### Create Station Flow
- Validation:
  - Request-level validation via CreateStationRequest enforces required fields and formats.
  - Optional cross-field or external checks can be delegated to ValidateStationAction.
- Processing:
  - StationService.createStation starts a transaction, calls CreateStationAction.
  - CreateStationAction persists RadioStation, builds derived data (e.g., profile), and dispatches StationCreated event.
- Error Handling:
  - Validation errors bubble up to the controller.
  - Transaction rollback on exceptions; service rethrows or maps to user-friendly errors.
- Side Effects:
  - Events trigger notifications, analytics, and cache invalidation.

```mermaid
flowchart TD
Start(["Start Create"]) --> ValidateReq["Validate Request Data"]
ValidateReq --> Valid{"Valid?"}
Valid --> |No| ReturnError["Return Validation Errors"]
Valid --> |Yes| BeginTx["Begin Transaction"]
BeginTx --> CallAction["Call CreateStationAction"]
CallAction --> Persist["Persist RadioStation"]
Persist --> BuildProfile["Build Derived Profile/Caches"]
BuildProfile --> DispatchEvent["Dispatch StationCreated"]
DispatchEvent --> CommitTx["Commit Transaction"]
CommitTx --> Success(["Success Response"])
ReturnError --> End(["End"])
CommitTx --> End
```

**Diagram sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

### Update Station Flow
- Validation:
  - UpdateStationRequest validates permitted fields and constraints.
  - QuickEditStationRequest supports partial updates with minimal fields.
- Processing:
  - StationService.updateStation begins a transaction, loads the station, and invokes UpdateStationAction.
  - UpdateStationAction applies changes, validates updated state, persists, and dispatches StationUpdated.
- Concurrency:
  - Use optimistic locking or versioning if implemented in the model to prevent lost updates.
- Error Handling:
  - Validation errors returned early; transaction rollback on persistence errors.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "Admin\\RadioController"
participant Request as "UpdateStationRequest"
participant Service as "StationService"
participant Action as "UpdateStationAction"
participant Model as "RadioStation"
participant Event as "StationUpdated"
Client->>Controller : "PATCH /admin/stations/{id}"
Controller->>Request : "validate()"
Request-->>Controller : "validated data"
Controller->>Service : "updateStation(id, data)"
Service->>Service : "beginTransaction()"
Service->>Action : "handle(id, data)"
Action->>Model : "find(id) and apply changes"
Model-->>Action : "updated entity"
Action-->>Service : "entity"
Service->>Event : "dispatch(StationUpdated)"
Service->>Service : "commitTransaction()"
Service-->>Controller : "station"
Controller-->>Client : "200 OK"
```

**Diagram sources**
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)

**Section sources**
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)

### Delete Station Flow (Soft Delete)
- Processing:
  - StationService.deleteStation begins a transaction, calls DeleteStationAction.
  - DeleteStationAction performs soft delete on RadioStation, cleans up related resources (images, promotions, caches), and dispatches StationDeleted.
- Cleanup:
  - Ensure cascading cleanup of dependent records and storage artifacts.
- Recovery:
  - Soft delete allows restoration by unsetting the deleted flag if needed.

```mermaid
flowchart TD
Start(["Start Delete"]) --> Load["Load Station by ID"]
Load --> Exists{"Exists and not deleted?"}
Exists --> |No| NotFound["Return Not Found"]
Exists --> |Yes| BeginTx["Begin Transaction"]
BeginTx --> SoftDelete["Soft Delete Station"]
SoftDelete --> Cleanup["Cleanup Related Resources"]
Cleanup --> DispatchEvent["Dispatch StationDeleted"]
DispatchEvent --> CommitTx["Commit Transaction"]
CommitTx --> Success(["Success Response"])
NotFound --> End(["End"])
CommitTx --> End
```

**Diagram sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)

**Section sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)

### Validation and External Checks
- ValidateStationAction centralizes complex validations:
  - Cross-field validation (e.g., stream URL format, port availability hints).
  - External checks (e.g., HTTP reachability, metadata fetch preview).
- Used by both create and update flows when additional assurance is required.

```mermaid
classDiagram
class ValidateStationAction {
+validate(stationData) array
+checkUrlReachability(url) bool
+normalizeFields(data) array
}
class CreateStationAction
class UpdateStationAction
class StationService
CreateStationAction --> ValidateStationAction : "uses"
UpdateStationAction --> ValidateStationAction : "uses"
StationService --> CreateStationAction : "orchestrates"
StationService --> UpdateStationAction : "orchestrates"
```

**Diagram sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

**Section sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

### Building Profiles and Discovery
- BuildStationProfileAction constructs derived profiles or caches based on station configuration.
- DiscoverStationAction integrates with external registries to find stations and optionally create them.

```mermaid
sequenceDiagram
participant Service as "StationService"
participant Profile as "BuildStationProfileAction"
participant Discover as "DiscoverStationAction"
participant Model as "RadioStation"
Service->>Profile : "buildProfile(stationId)"
Profile->>Model : "load station"
Profile-->>Service : "profile data"
Service->>Discover : "discover(query)"
Discover-->>Service : "discovery results"
```

**Diagram sources**
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

### Metadata Refresh
- RefreshMetadataAction triggers asynchronous metadata refresh jobs and updates caches accordingly.

```mermaid
sequenceDiagram
participant Service as "StationService"
participant Action as "RefreshMetadataAction"
participant Job as "FetchStationMetadataJob"
participant Cache as "MetadataCache"
Service->>Action : "refreshMetadata(stationId)"
Action->>Job : "dispatch(job)"
Job->>Cache : "update metadata"
Job-->>Action : "completed"
Action-->>Service : "success"
```

**Diagram sources**
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

**Section sources**
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

## Dependency Analysis
- Controllers depend on Services and Request validators.
- Services depend on Actions and Models.
- Actions depend on Models and may dispatch Events.
- Migrations define schema including soft delete columns.

```mermaid
graph LR
RC["Admin\\RadioController"] --> SRV["StationService"]
RC --> CR["CreateStationRequest"]
RC --> UR["UpdateStationRequest"]
RC --> QR["QuickEditStationRequest"]
SRV --> CRA["CreateStationAction"]
SRV --> URA["UpdateStationAction"]
SRV --> DEA["DeleteStationAction"]
SRV --> VSA["ValidateStationAction"]
SRV --> BPA["BuildStationProfileAction"]
SRV --> DSA["DiscoverStationAction"]
SRV --> RMA["RefreshMetadataAction"]
CRA --> RS["RadioStation"]
URA --> RS
DEA --> RS
RS --> MIG["Migrations (radio tables)"]
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Http/Requests/Admin/QuickEditStationRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Performance Considerations
- Prefer batch operations for bulk updates where possible.
- Offload heavy tasks (metadata refresh, discovery) to background jobs.
- Use caching for derived profiles and metadata to reduce repeated computations.
- Keep transactions short; avoid long-running I/O inside transactions.
- Index frequently queried fields in migrations to improve performance.

## Troubleshooting Guide
- Concurrent Modifications:
  - Implement optimistic locking or version fields in the model to detect conflicts.
  - Retry logic around transactions can mitigate transient contention.
- Validation Failures:
  - Inspect request validator messages; ensure client-side and server-side rules align.
  - For external validation failures (e.g., unreachable stream URL), surface actionable errors.
- Cleanup Procedures:
  - On delete, verify all related resources (images, promotions, caches) are removed.
  - Use events to trigger cleanup listeners consistently.
- Soft Deletes:
  - Confirm queries filter out soft-deleted records unless explicitly requested.
  - Provide restore functionality by unsetting the soft delete flag.

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Conclusion
The station lifecycle management system leverages a clear separation of concerns through action classes orchestrated by a service layer. Transactions and events ensure consistency and decoupled side effects. Soft deletes enable safe removal with recovery options. Following the documented patterns helps maintain robustness, scalability, and extensibility across create, update, and delete operations.