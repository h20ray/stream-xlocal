# Station Management

<cite>
**Referenced Files in This Document**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [QuickEditStationRequest.php](file://modules/Radio/Requests/Admin/QuickEditStationRequest.php)
- [DiscoverRequest.php](file://modules/Radio/Http/Requests/Admin/DiscoverRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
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
10. [Appendices](#appendices)

## Introduction
This document explains the station management system within the Radio module. It covers the complete lifecycle of a station: creation, discovery/manual entry, validation, active broadcasting, and deletion. It documents the StationService class and its core operations (validation, status management, state transitions), the action classes that encapsulate business logic, and the automated discovery system that validates streaming endpoints and extracts metadata. Practical examples are provided for creating stations programmatically, handling different streaming protocols, implementing custom validation rules, and managing station states. Error handling strategies, transaction management, and data consistency patterns are also addressed.

## Project Structure
The Radio module is organized by feature with clear separation between actions, services, providers, models, DTOs, HTTP controllers, jobs, events, migrations, and configuration. The station management domain spans these areas:

- Actions: CreateStationAction, UpdateStationAction, DeleteStationAction, ValidateStationAction, DiscoverStationAction, BuildStationProfileAction, RefreshMetadataAction
- Services: StationService, ProviderManager, DiscoveryService, MetadataService, HealthService, UrlNormalizationService
- Providers: IcecastProvider, ShoutcastProvider, AzuraCastProvider, ManualProvider
- Models: RadioStation and related entities (health logs, analytics, revisions)
- DTOs: DiscoveryResult, HealthInfo, ListenersInfo, MetadataInfo
- HTTP Controllers: Admin and Front controllers for station CRUD, discovery, monitoring
- Jobs: Health checks, metadata fetching, validation
- Events: Lifecycle events for created/updated/deleted/status changed/health updated
- Migrations: Schema definitions for radio tables

```mermaid
graph TB
subgraph "Radio Module"
A["Actions<br/>Create/Update/Delete/Validate/Discover"]
B["Services<br/>StationService, ProviderManager, DiscoveryService"]
C["Providers<br/>Icecast, Shoutcast, AzuraCast, Manual"]
D["Models<br/>RadioStation + related"]
E["DTOs<br/>DiscoveryResult, HealthInfo, etc."]
F["HTTP Controllers<br/>Admin/Front"]
G["Jobs<br/>HealthCheck, FetchMetadata, Validate"]
H["Events<br/>Lifecycle & Health"]
I["Migrations<br/>Schema"]
end
F --> A
A --> B
B --> C
B --> D
B --> E
B --> G
B --> H
D --> I
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)
- [HealthInfo.php](file://modules/Radio/DTO/HealthInfo.php)
- [ListenersInfo.php](file://modules/Radio/DTO/ListenersInfo.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

## Core Components
- StationService: Central orchestrator for station lifecycle operations including validation, persistence, status transitions, health checks, and metadata refresh. It coordinates with action classes and services to ensure consistent state changes and event emission.
- Action Classes: Encapsulate single-responsibility business logic for create, update, delete, validate, discover, build profile, and refresh metadata. They coordinate requests, validations, service calls, transactions, and events.
- Providers: Implement protocol-specific logic for discovery and metadata extraction (Icecast, Shoutcast, AzuraCast, Manual).
- Services: ProviderManager resolves provider instances; DiscoveryService performs endpoint validation and metadata extraction; MetadataService manages metadata caching and enrichment; HealthService handles periodic health checks and logging; UrlNormalizationService standardizes URLs before processing.
- Models and DTOs: Represent persistent entities and structured data returned from external endpoints or internal computations.
- Jobs: Offload long-running tasks like health checks, metadata fetching, and validation to queues.
- Events: Emit lifecycle and health updates for decoupled consumers.

Key responsibilities and interactions:
- Validation: Request-level validation via form requests and action-level validation via ValidateStationAction and UrlNormalizationService.
- Status Management: Transitions between draft, enabled, disabled, and offline states based on health checks and manual toggles.
- State Transitions: Enforced through StationService methods and persisted with revision tracking.
- Transactions: Used around multi-step writes to maintain consistency across station records and related entities.
- Data Consistency: Achieved via atomic operations, event-driven side effects, and revision history.

**Section sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)

## Architecture Overview
The station management architecture follows a layered approach:
- Controllers handle HTTP requests and delegate to actions.
- Actions orchestrate use cases using services and repositories.
- Services implement domain logic and interact with providers and models.
- Providers abstract protocol-specific behaviors.
- Jobs perform background work triggered by services/actions.
- Events broadcast state changes to listeners.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "Admin RadioController"
participant Action as "CreateStationAction"
participant Service as "StationService"
participant Validator as "ValidateStationAction"
participant ProviderMgr as "ProviderManager"
participant Provider as "IcecastProvider"
participant Model as "RadioStation"
participant Job as "HealthCheckStationJob"
participant Event as "StationCreated"
Client->>Controller : "POST /admin/stations"
Controller->>Action : "handle(request)"
Action->>Validator : "validate(data)"
Validator-->>Action : "validated payload"
Action->>Service : "createStation(payload)"
Service->>Model : "persist(new station)"
Service->>Event : "emit StationCreated"
Service->>ProviderMgr : "resolve(provider)"
ProviderMgr->>Provider : "get instance"
Service->>Job : "dispatch HealthCheckStationJob"
Job-->>Service : "update health status"
Service-->>Action : "station entity"
Action-->>Controller : "result"
Controller-->>Client : "201 Created"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

## Detailed Component Analysis

### StationService
StationService is the primary coordinator for station lifecycle operations. It encapsulates:
- Creation: Validates input, persists the station, initializes default settings, emits lifecycle events, and schedules health checks.
- Updates: Applies validated changes, ensures status transitions are valid, records revisions, and triggers metadata refresh if needed.
- Deletion: Performs soft/hard deletes depending on policy, cleans up related records, and emits deletion events.
- Validation: Uses ValidateStationAction and UrlNormalizationService to enforce constraints and normalize URLs.
- Status Management: Manages transitions between states such as draft, enabled, disabled, and offline, considering health check results.
- State Transitions: Ensures only allowed transitions occur and persists them with audit trails.
- Integration: Works with ProviderManager to resolve protocol-specific behavior and dispatches Jobs for asynchronous tasks.

```mermaid
classDiagram
class StationService {
+createStation(data)
+updateStation(id, data)
+deleteStation(id)
+validateStation(data)
+setStatus(stationId, status)
+refreshMetadata(stationId)
-normalizeUrl(url)
-transitionStatus(current, target)
-emitEvent(event)
}
class ValidateStationAction {
+execute(data)
}
class UrlNormalizationService {
+normalize(url) string
}
class ProviderManager {
+resolve(protocol) Provider
}
class HealthCheckStationJob {
+handle()
}
class StationCreated {
+station
}
StationService --> ValidateStationAction : "uses"
StationService --> UrlNormalizationService : "uses"
StationService --> ProviderManager : "uses"
StationService --> HealthCheckStationJob : "dispatches"
StationService --> StationCreated : "emits"
```

**Diagram sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)

**Section sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)

### Action Classes
Action classes encapsulate discrete business operations:
- CreateStationAction: Orchestrates creation flow, delegates validation, persists via StationService, emits events, and schedules health checks.
- UpdateStationAction: Handles updates, enforces transition rules, records revisions, and optionally refreshes metadata.
- DeleteStationAction: Manages deletion with cleanup and event emission.
- ValidateStationAction: Centralized validation logic for station data, integrates URL normalization and custom rules.
- DiscoverStationAction: Initiates discovery workflow, uses DiscoveryService and ProviderManager to probe endpoints and extract metadata.
- BuildStationProfileAction: Constructs a normalized profile object from discovered or manual inputs.
- RefreshMetadataAction: Triggers metadata refresh asynchronously and updates caches.

```mermaid
flowchart TD
Start(["Action Entry"]) --> Validate["Validate Input"]
Validate --> Valid{"Valid?"}
Valid --> |No| ReturnError["Return Validation Errors"]
Valid --> |Yes| Persist["Persist Entity via StationService"]
Persist --> Transition["Apply Status Transition"]
Transition --> Events["Emit Lifecycle Events"]
Events --> Schedule["Dispatch Background Jobs"]
Schedule --> End(["Action Exit"])
```

**Diagram sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

### Automated Station Discovery System
The discovery system validates streaming endpoints and extracts metadata:
- DiscoveryService coordinates endpoint probing, protocol detection, and metadata extraction.
- ProviderManager resolves the appropriate provider based on protocol hints or configuration.
- Providers implement protocol-specific logic:
  - IcecastProvider: Queries mount points and stream info.
  - ShoutcastProvider: Parses server responses for metadata.
  - AzuraCastProvider: Integrates with AzuraCast API endpoints.
  - ManualProvider: Accepts manually entered details without probing.
- DTOs structure results: DiscoveryResult, HealthInfo, ListenersInfo, MetadataInfo.
- Jobs run discovery asynchronously to avoid blocking requests.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "StationDiscoveryController"
participant Action as "DiscoverStationAction"
participant Service as "DiscoveryService"
participant ProviderMgr as "ProviderManager"
participant Provider as "IcecastProvider"
participant DTO as "DiscoveryResult"
Client->>Controller : "POST /admin/discover"
Controller->>Action : "handle(discover request)"
Action->>Service : "discover(url)"
Service->>ProviderMgr : "resolve(url)"
ProviderMgr->>Provider : "get instance"
Provider->>Provider : "probe endpoint"
Provider-->>Service : "metadata + health"
Service-->>Action : "DiscoveryResult"
Action-->>Controller : "result"
Controller-->>Client : "200 OK"
```

**Diagram sources**
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

**Section sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [DiscoveryResult.php](file://modules/Radio/DTO/DiscoveryResult.php)

### Health Monitoring and Status Management
Health checks determine whether a station is online, offline, or degraded:
- HealthService orchestrates periodic checks and aggregates results.
- HealthCheckJob and HealthCheckStationJob execute checks and update statuses.
- RadioStationHealthLog stores historical health data.
- StationStatusChanged and StationHealthUpdated events notify consumers.
- Status transitions consider health outcomes and manual overrides.

```mermaid
flowchart TD
Start(["Health Check Trigger"]) --> Probe["Probe Endpoint via Provider"]
Probe --> Result{"Endpoint Reachable?"}
Result --> |No| MarkOffline["Mark Station Offline"]
Result --> |Yes| ExtractMeta["Extract Metadata"]
ExtractMeta --> UpdateHealth["Update Health Info"]
UpdateHealth --> Log["Write Health Log"]
Log --> EmitEvent["Emit StationHealthUpdated"]
EmitEvent --> End(["Done"])
MarkOffline --> EmitEvent
```

**Diagram sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)

### Metadata Management
MetadataService enriches station information:
- Fetches current track, artist, title, and artwork.
- Caches metadata to reduce external calls.
- RefreshMetadataAction triggers updates and updates RadioMetadataCache.
- Supports multiple sources and fallback strategies.

```mermaid
sequenceDiagram
participant Service as "MetadataService"
participant Action as "RefreshMetadataAction"
participant Provider as "IcecastProvider"
participant Cache as "RadioMetadataCache"
Action->>Service : "refresh(stationId)"
Service->>Provider : "fetch metadata"
Provider-->>Service : "MetadataInfo"
Service->>Cache : "store/update"
Service-->>Action : "success"
```

**Diagram sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [MetadataInfo.php](file://modules/Radio/DTO/MetadataInfo.php)

### Data Models and Relationships
The station domain includes several related entities:
- RadioStation: Core station record with status, URL, protocol, and metadata fields.
- RadioStationHealthLog: Historical health check results.
- RadioStationAnalytics: Aggregated metrics and listener counts.
- RadioStationRevision: Audit trail for station changes.

```mermaid
erDiagram
RADIO_STATION {
int id PK
string name
string url
enum status
timestamp created_at
timestamp updated_at
}
RADIO_STATION_HEALTH_LOG {
int id PK
int station_id FK
boolean reachable
text error_message
timestamp checked_at
}
RADIO_STATION_ANALYTICS {
int id PK
int station_id FK
int listeners
timestamp recorded_at
}
RADIO_STATION_REVISION {
int id PK
int station_id FK
text changes
timestamp created_at
}
RADIO_STATION ||--o{ RADIO_STATION_HEALTH_LOG : "has many"
RADIO_STATION ||--o{ RADIO_STATION_ANALYTICS : "has many"
RADIO_STATION ||--o{ RADIO_STATION_REVISION : "has many"
```

**Diagram sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)

## Dependency Analysis
The following diagram shows key dependencies among components involved in station management:

```mermaid
graph TB
Controller["Admin RadioController"] --> CreateAction["CreateStationAction"]
Controller --> UpdateAction["UpdateStationAction"]
Controller --> DeleteAction["DeleteStationAction"]
Controller --> DiscoverAction["DiscoverStationAction"]
CreateAction --> StationService
UpdateAction --> StationService
DeleteAction --> StationService
DiscoverAction --> DiscoveryService
StationService --> ValidateAction["ValidateStationAction"]
StationService --> ProviderManager
ProviderManager --> IcecastProvider
ProviderManager --> ShoutcastProvider
ProviderManager --> AzuraCastProvider
ProviderManager --> ManualProvider
StationService --> HealthCheckJob
StationService --> StationCreated
StationService --> StationUpdated
StationService --> StationDeleted
StationService --> StationStatusChanged
StationService --> StationHealthUpdated
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [StationDeleted.php](file://modules/Radio/Events/StationDeleted.php)
- [StationStatusChanged.php](file://modules/Radio/Events/StationStatusChanged.php)
- [StationHealthUpdated.php](file://modules/Radio/Events/StationHealthUpdated.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

## Performance Considerations
- Asynchronous Processing: Use Jobs for health checks and metadata fetching to avoid blocking HTTP requests.
- Caching: Leverage metadata caches to reduce external API calls and improve response times.
- Connection Limits: Configure timeouts and retries for streaming endpoints to prevent resource exhaustion.
- Batch Operations: When updating multiple stations, batch database writes and minimize event emissions.
- Indexing: Ensure database indexes on frequently queried fields (status, url, timestamps) for efficient filtering and sorting.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and strategies:
- Validation Failures: Inspect request payloads and custom validation rules in ValidateStationAction and form requests.
- Endpoint Reachability: Verify network connectivity and firewall rules; review health logs and job failures.
- Metadata Extraction Errors: Check provider implementations and adjust parsing logic; inspect DTO structures for missing fields.
- Status Inconsistencies: Review status transitions and event emissions; ensure health checks are running and updating statuses correctly.
- Transaction Rollbacks: Confirm that multi-step operations wrap database writes in transactions and handle exceptions properly.

Operational tips:
- Monitor queue workers for failed jobs and retry policies.
- Enable detailed logging for provider calls and health checks.
- Use revision history to trace changes and identify root causes.

**Section sources**
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)

## Conclusion
The station management system in the Radio module provides a robust, extensible framework for managing streaming stations across multiple protocols. Through well-defined actions, services, providers, and asynchronous jobs, it supports the full lifecycle from creation to deletion while ensuring data consistency, reliable health monitoring, and rich metadata enrichment. The design promotes scalability and maintainability by separating concerns and leveraging events and queues for decoupled processing.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Practical Examples

- Creating a station programmatically:
  - Use CreateStationAction with validated data and persist via StationService.
  - Reference: [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php), [StationService.php](file://modules/Radio/Services/StationService.php)

- Handling different streaming protocols:
  - Resolve providers via ProviderManager and call protocol-specific methods.
  - Reference: [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php), [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php), [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php), [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php), [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

- Implementing custom validation rules:
  - Extend ValidateStationAction and integrate UrlNormalizationService for URL sanitization.
  - Reference: [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php), [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)

- Managing station states:
  - Apply status transitions through StationService and monitor via health checks.
  - Reference: [StationService.php](file://modules/Radio/Services/StationService.php), [HealthService.php](file://modules/Radio/Services/HealthService.php)

- Error handling strategies:
  - Wrap operations in transactions, emit events for side effects, and log errors consistently.
  - Reference: [StationService.php](file://modules/Radio/Services/StationService.php), [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)

- Transaction management and data consistency:
  - Use database transactions for multi-entity writes and ensure rollback on failure.
  - Reference: [StationService.php](file://modules/Radio/Services/StationService.php), [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)