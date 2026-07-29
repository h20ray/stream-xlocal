# Radio Station Management

<cite>
**Referenced Files in This Document**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [api.php](file://modules/Radio/Routes/api.php)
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
This document describes the radio station management system with a focus on:
- Comprehensive station administration interface
- Multi-step creation wizard for adding new stations
- Bulk operations and individual editing capabilities
- Station discovery integration and manual entry workflows
- Automated validation and metadata refresh processes
- Health monitoring dashboard with real-time status, metrics, and alerting
- Analytics interface covering listener statistics, streaming quality, and usage patterns
- Practical configuration examples for Icecast, Shoutcast, and AzuraCast
- Troubleshooting connectivity, metadata synchronization, and performance optimization strategies

The system is implemented as a modular feature within a Laravel application using Inertia.js/Vue for the frontend and queued jobs for background processing.

## Project Structure
The Radio module encapsulates controllers, actions, services, providers, models, routes, and Vue pages that implement the end-to-end station lifecycle:
- Controllers expose admin endpoints for listing, creating, updating, deleting, discovering, importing/exporting, and monitoring stations.
- Actions orchestrate business logic for create/update/delete/discover/validate/build profile/refresh metadata.
- Services provide reusable capabilities for discovery, health checks, metadata retrieval, provider management, and URL normalization.
- Providers implement protocol-specific integrations (Icecast, Shoutcast, AzuraCast, Manual).
- Models persist station data, health logs, analytics, song history, and related entities.
- Routes define web and API endpoints for admin and public features.
- Vue pages render the multi-step wizard, bulk operations, edit tabs, monitoring dashboard, and analytics views.

```mermaid
graph TB
subgraph "Admin UI"
CW["CreateWizard.vue"]
ST["Stations.vue"]
ED["Edit.vue"]
MON["Monitoring.vue"]
ANA["Analytics.vue"]
end
subgraph "Backend (Laravel)"
RC["RadioController"]
SD["StationDiscoveryController"]
IE["StationImportExportController"]
SM["StationMonitoringController"]
ACT_CREATE["CreateStationAction"]
ACT_UPDATE["UpdateStationAction"]
ACT_DELETE["DeleteStationAction"]
ACT_DISCOVER["DiscoverStationAction"]
ACT_VALIDATE["ValidateStationAction"]
ACT_PROFILE["BuildStationProfileAction"]
ACT_REFRESH["RefreshMetadataAction"]
SVC_DISC["DiscoveryService"]
SVC_HEALTH["HealthService"]
SVC_META["MetadataService"]
PROV_MGR["ProviderManager"]
PRV_ICE["IcecastProvider"]
PRV_SHO["ShoutcastProvider"]
PRV_AZU["AzuraCastProvider"]
PRV_MAN["ManualProvider"]
JOB_HC["HealthCheckJob"]
JOB_HCS["HealthCheckStationJob"]
JOB_FM["FetchMetadataJob"]
JOB_FSM["FetchStationMetadataJob"]
JOB_VAL["ValidateStationJob"]
MOD_ST["RadioStation"]
MOD_HL["RadioStationHealthLog"]
MOD_AN["RadioStationAnalytics"]
MOD_SH["RadioSongHistory"]
end
CW --> RC
ST --> RC
ED --> RC
MON --> SM
ANA --> RC
RC --> ACT_CREATE
RC --> ACT_UPDATE
RC --> ACT_DELETE
RC --> ACT_DISCOVER
RC --> ACT_VALIDATE
RC --> ACT_PROFILE
RC --> ACT_REFRESH
ACT_DISCOVER --> SVC_DISC
ACT_VALIDATE --> SVC_DISC
ACT_REFRESH --> SVC_META
ACT_PROFILE --> PROV_MGR
ACT_UPDATE --> PROV_MGR
PROV_MGR --> PRV_ICE
PROV_MGR --> PRV_SHO
PROV_MGR --> PRV_AZU
PROV_MGR --> PRV_MAN
SVC_HEALTH --> JOB_HC
JOB_HC --> JOB_HCS
SVC_META --> JOB_FM
JOB_FM --> JOB_FSM
ACT_VALIDATE --> JOB_VAL
ACT_CREATE --> MOD_ST
ACT_UPDATE --> MOD_ST
ACT_DELETE --> MOD_ST
JOB_HCS --> MOD_HL
SVC_META --> MOD_AN
SVC_META --> MOD_SH
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

**Section sources**
- [web.php](file://modules/Radio/Routes/web.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- Admin controllers coordinate user requests and delegate to actions/services.
- Actions encapsulate domain operations such as creating, updating, deleting, discovering, validating, building profiles, and refreshing metadata.
- Services implement cross-cutting concerns like discovery, health checks, metadata fetching, and provider orchestration.
- Providers abstract protocol-specific interactions with streaming backends.
- Jobs handle asynchronous tasks for health checks, metadata updates, and validations.
- Models represent persistent entities for stations, health logs, analytics, and song history.
- Vue pages deliver interactive admin experiences including wizards, lists, editors, dashboards, and analytics.

Key responsibilities:
- Creation wizard orchestrates step-by-step input, validation, and persistence.
- Bulk operations enable mass updates and imports/exports.
- Monitoring dashboard aggregates health logs and metrics.
- Analytics page surfaces listener counts, streaming quality indicators, and usage trends.

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)

## Architecture Overview
The system follows a layered architecture:
- Presentation layer: Vue pages via Inertia render admin interfaces.
- Application layer: Controllers accept requests and call action classes.
- Domain layer: Actions orchestrate services and providers.
- Infrastructure layer: Providers communicate with external streaming systems; jobs perform background work; models persist data.

```mermaid
sequenceDiagram
participant AdminUI as "Admin UI (Vue)"
participant Controller as "RadioController"
participant Action as "CreateStationAction"
participant Service as "DiscoveryService"
participant ProviderMgr as "ProviderManager"
participant Provider as "IcecastProvider"
participant DB as "Database"
AdminUI->>Controller : "POST /admin/stations"
Controller->>Action : "create(request)"
Action->>Service : "discover(url)"
Service->>ProviderMgr : "resolve(url)"
ProviderMgr->>Provider : "fetchInfo()"
Provider-->>Service : "discovery result"
Service-->>Action : "validated payload"
Action->>DB : "persist station"
DB-->>Action : "station id"
Action-->>Controller : "result"
Controller-->>AdminUI : "redirect with success"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Detailed Component Analysis

### Station Administration Interface
- The admin interface provides:
  - A multi-step creation wizard for guided station setup.
  - A list view supporting bulk operations and quick edits.
  - An edit page with multiple tabs for detailed configuration.
  - A monitoring dashboard for health status and alerts.
  - An analytics page for listener stats and streaming quality.

```mermaid
flowchart TD
Start(["Open Admin"]) --> Wizard["CreateWizard.vue"]
Start --> List["Stations.vue"]
Start --> Edit["Edit.vue"]
Start --> Monitor["Monitoring.vue"]
Start --> Analyze["Analytics.vue"]
Wizard --> Validate["Validation & Preview"]
Validate --> Persist["Persist via RadioController"]
Persist --> Success["Success Feedback"]
List --> BulkOps["Bulk Operations"]
List --> QuickEdit["Quick Edit"]
Edit --> Tabs["Tabs: General, Streaming, Metadata, etc."]
Tabs --> Save["Save Changes"]
Monitor --> Health["Real-time Status & Alerts"]
Analyze --> Metrics["Listener Stats & Quality Metrics"]
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)

**Section sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)

### Multi-Step Creation Wizard
- Steps include:
  - Basic info (name, description, category).
  - Streaming source selection (protocol, host, port, mount).
  - Discovery preview and validation.
  - Finalize and save.
- Validation occurs at each step and before persistence.
- On success, the wizard redirects to the station list or detail view.

```mermaid
sequenceDiagram
participant User as "Admin User"
participant Wizard as "CreateWizard.vue"
participant Controller as "RadioController"
participant Action as "CreateStationAction"
participant Service as "DiscoveryService"
participant Provider as "IcecastProvider"
participant DB as "Database"
User->>Wizard : "Fill steps"
Wizard->>Controller : "Submit step N"
Controller->>Action : "prepare(payload)"
Action->>Service : "discover(url)"
Service->>Provider : "fetchInfo()"
Provider-->>Service : "info"
Service-->>Action : "preview"
Action-->>Wizard : "validation results"
Wizard->>Controller : "Finalize"
Controller->>Action : "create(finalPayload)"
Action->>DB : "insert station"
DB-->>Action : "id"
Action-->>Controller : "success"
Controller-->>User : "redirect"
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)

### Bulk Station Operations
- Supported operations:
  - Import stations from CSV/JSON.
  - Export current station set.
  - Mass update fields (e.g., category, enabled flag).
  - Trigger bulk health checks or metadata refresh.
- Implemented via dedicated controller and service calls.

```mermaid
sequenceDiagram
participant Admin as "Admin UI"
participant ImportCtrl as "StationImportExportController"
participant Service as "DiscoveryService"
participant ProviderMgr as "ProviderManager"
participant Provider as "ShoutcastProvider"
participant DB as "Database"
Admin->>ImportCtrl : "POST /admin/stations/import"
ImportCtrl->>Service : "parse(file)"
Service->>ProviderMgr : "resolve(each url)"
ProviderMgr->>Provider : "fetchInfo()"
Provider-->>Service : "results"
Service-->>ImportCtrl : "normalized records"
ImportCtrl->>DB : "bulk insert/update"
DB-->>ImportCtrl : "summary"
ImportCtrl-->>Admin : "import report"
```

**Diagram sources**
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)

### Individual Station Editing
- Edit page organizes settings into tabs:
  - General information
  - Streaming configuration (protocol-specific)
  - Metadata and artwork
  - Promotions and banners
  - Integrations and plugins
  - Revisions and audit logs
- Updates are validated and persisted through actions.

```mermaid
sequenceDiagram
participant Editor as "Edit.vue"
participant Controller as "RadioController"
participant Action as "UpdateStationAction"
participant ProviderMgr as "ProviderManager"
participant DB as "Database"
Editor->>Controller : "PUT /admin/stations/{id}"
Controller->>Action : "update(id, payload)"
Action->>ProviderMgr : "validate config"
ProviderMgr-->>Action : "ok"
Action->>DB : "save changes"
DB-->>Action : "updated"
Action-->>Controller : "result"
Controller-->>Editor : "success + updated model"
```

**Diagram sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

### Station Discovery System Integration
- Discovery resolves a URL to a known provider based on scheme/host patterns.
- Provider implementations fetch live info (listeners, title, bitrate).
- Results feed into previews and auto-fill station details.

```mermaid
classDiagram
class ProviderManager {
+resolve(url) Provider
+list() string[]
}
class IcecastProvider {
+fetchInfo(url) Info
}
class ShoutcastProvider {
+fetchInfo(url) Info
}
class AzuraCastProvider {
+fetchInfo(url) Info
}
class ManualProvider {
+fetchInfo(url) Info
}
class DiscoveryService {
+discover(url) Result
}
ProviderManager --> IcecastProvider : "maps"
ProviderManager --> ShoutcastProvider : "maps"
ProviderManager --> AzuraCastProvider : "maps"
ProviderManager --> ManualProvider : "fallback"
DiscoveryService --> ProviderManager : "uses"
```

**Diagram sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

**Section sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

### Manual Station Entry Workflows
- When discovery fails or for custom setups, users can manually configure:
  - Protocol selection
  - Host/port/mount
  - Authentication credentials
  - Custom metadata endpoints
- Manual entries bypass discovery and rely on direct provider calls.

```mermaid
flowchart TD
Start(["Manual Entry"]) --> SelectProto["Select Protocol"]
SelectProto --> FillFields["Fill Host/Port/Mount/Creds"]
FillFields --> TestConn["Test Connection"]
TestConn --> ConnOK{"Connected?"}
ConnOK --> |No| Retry["Adjust Settings"]
ConnOK --> |Yes| Save["Save Station"]
Retry --> TestConn
Save --> End(["Done"])
```

**Diagram sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

### Automated Validation Processes
- Validation runs:
  - Client-side during wizard steps
  - Server-side before persistence
  - Asynchronously via jobs for long-running checks
- Validation covers URL format, network reachability, authentication, and metadata availability.

```mermaid
sequenceDiagram
participant UI as "CreateWizard.vue"
participant Controller as "RadioController"
participant Job as "ValidateStationJob"
participant Service as "DiscoveryService"
participant Provider as "IcecastProvider"
UI->>Controller : "Validate request"
Controller->>Job : "dispatch(ValidateStationJob)"
Job->>Service : "discover(url)"
Service->>Provider : "fetchInfo()"
Provider-->>Service : "status"
Service-->>Job : "validation result"
Job-->>Controller : "queued completion"
Controller-->>UI : "async feedback"
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)

**Section sources**
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)

### Health Monitoring Dashboard
- Real-time status and historical logs are aggregated and displayed.
- Background jobs periodically check station health and record latency and status.
- Alerting integrates with notifications when stations go offline.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant HCJob as "HealthCheckJob"
participant HCSJob as "HealthCheckStationJob"
participant HealthSvc as "HealthService"
participant Provider as "ShoutcastProvider"
participant DB as "RadioStationHealthLog"
Scheduler->>HCJob : "run every N minutes"
HCJob->>HCSJob : "dispatch per station"
HCSJob->>HealthSvc : "check(station)"
HealthSvc->>Provider : "probe endpoint"
Provider-->>HealthSvc : "status + latency"
HealthSvc->>DB : "log result"
DB-->>HCJob : "ack"
HCJob-->>Scheduler : "done"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

**Section sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)

### Analytics Interface
- Surfaces:
  - Listener counts over time
  - Streaming quality metrics (bitrate, uptime)
  - Usage patterns by station and category
- Data sourced from analytics and song history models.

```mermaid
sequenceDiagram
participant Analyst as "Analytics.vue"
participant Controller as "RadioController"
participant ModelAn as "RadioStationAnalytics"
participant ModelSH as "RadioSongHistory"
Analyst->>Controller : "GET /admin/stations/analytics"
Controller->>ModelAn : "query(timeframe)"
Controller->>ModelSH : "aggregate events"
ModelAn-->>Controller : "metrics"
ModelSH-->>Controller : "usage patterns"
Controller-->>Analyst : "charts data"
```

**Diagram sources**
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

**Section sources**
- [Analytics.vue](file://resources/js/pages/radio/Analytics.vue)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)

### Configuration Examples

#### Icecast
- Configure protocol to Icecast, then set host, port, mount point, and optional password.
- Use discovery to prefill metadata if supported.
- Validate connection via the wizard’s test step.

```mermaid
flowchart TD
A["Select 'Icecast'"] --> B["Enter Host/Port/Mount"]
B --> C["Provide Password if required"]
C --> D["Run Discovery/Validation"]
D --> E{"OK?"}
E --> |Yes| F["Save Station"]
E --> |No| G["Adjust Credentials/Network"]
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)

**Section sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)

#### Shoutcast
- Choose Shoutcast protocol, enter server address and stream ID.
- Some endpoints may require API keys; ensure they are configured.
- Use bulk import to onboard many Shoutcast streams quickly.

```mermaid
flowchart TD
A["Select 'Shoutcast'"] --> B["Enter Server + Stream ID"]
B --> C["Set API Key if needed"]
C --> D["Validate"]
D --> E{"OK?"}
E --> |Yes| F["Save"]
E --> |No| G["Check Network/Auth"]
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)

**Section sources**
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)

#### AzuraCast
- Integrate via AzuraCast provider using instance URL and API key.
- Supports rich metadata and listener counts.
- Useful for centralized station management across multiple instances.

```mermaid
flowchart TD
A["Select 'AzuraCast'"] --> B["Instance URL + API Key"]
B --> C["Select Stations"]
C --> D["Sync Metadata"]
D --> E{"Sync OK?"}
E --> |Yes| F["Save Integrations"]
E --> |No| G["Verify Permissions/URL"]
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)

**Section sources**
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)

### Setting Up Automated Health Checks
- Schedule periodic health checks using the job pipeline.
- Adjust frequency and thresholds via configuration.
- Review logs and alerts in the monitoring dashboard.

```mermaid
sequenceDiagram
participant Config as "radio.php"
participant Scheduler as "Scheduler"
participant HCJob as "HealthCheckJob"
participant HCSJob as "HealthCheckStationJob"
participant DB as "RadioStationHealthLog"
Config-->>Scheduler : "interval, thresholds"
Scheduler->>HCJob : "trigger"
HCJob->>HCSJob : "per-station"
HCSJob->>DB : "write log"
DB-->>Scheduler : "available for dashboard"
```

**Diagram sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [radio.php](file://modules/Radio/Config/radio.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

### Generating Custom Reports
- Use export functionality to generate CSV/JSON reports for stations, health logs, and analytics.
- Filter by date range, categories, and status.
- Automate recurring exports via scheduled jobs.

```mermaid
flowchart TD
A["Open Imports/Exports"] --> B["Select Report Type"]
B --> C["Apply Filters"]
C --> D["Generate File"]
D --> E["Download or Schedule Recurring"]
```

**Diagram sources**
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

## Dependency Analysis
- Controllers depend on actions for business logic.
- Actions depend on services and providers for external interactions.
- Services coordinate providers and jobs.
- Jobs interact with models to persist state.
- Vue pages consume controller endpoints and display results.

```mermaid
graph LR
Vue["Vue Pages"] --> Ctrl["Controllers"]
Ctrl --> Act["Actions"]
Act --> Svc["Services"]
Svc --> ProvMgr["ProviderManager"]
ProvMgr --> Prov["Providers"]
Svc --> Jobs["Jobs"]
Jobs --> Models["Models"]
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Performance Considerations
- Prefer async jobs for heavy operations (health checks, metadata refresh, validation).
- Cache provider responses where appropriate to reduce external calls.
- Tune scheduler intervals to balance freshness and load.
- Use pagination and filtering in admin lists and analytics queries.
- Optimize database indexes for frequently queried fields (timestamps, statuses).

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Connectivity failures:
  - Verify host/port/mount and firewall rules.
  - Check provider-specific authentication requirements.
  - Use the wizard’s test step to validate connections.
- Metadata synchronization problems:
  - Ensure metadata endpoints are reachable and correctly formatted.
  - Refresh metadata manually or via scheduled jobs.
  - Inspect logs for errors returned by providers.
- Performance bottlenecks:
  - Reduce health check frequency or batch size.
  - Enable caching for discovery results.
  - Profile database queries used by analytics and monitoring.

Operational references:
- Health logs and monitoring dashboard for diagnosing outages.
- Import/export tools for verifying data consistency.
- Validation jobs for preemptive error detection.

**Section sources**
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)

## Conclusion
The radio station management system provides a robust, extensible platform for administering streaming stations across multiple protocols. Its modular design separates concerns between UI, controllers, actions, services, providers, and jobs, enabling scalable operations, automated health monitoring, and comprehensive analytics. With practical configuration examples and troubleshooting guidance, operators can efficiently onboard, maintain, and optimize their radio infrastructure.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices
- Route definitions for admin endpoints and APIs.
- Configuration options for scheduling and provider behavior.
- Data models schema for stations, health logs, analytics, and song history.

**Section sources**
- [web.php](file://modules/Radio/Routes/web.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)