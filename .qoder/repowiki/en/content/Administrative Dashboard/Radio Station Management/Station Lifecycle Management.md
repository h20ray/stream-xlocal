# Station Lifecycle Management

<cite>
**Referenced Files in This Document**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [LyricsManager.vue](file://resources/js/pages/radio/LyricsManager.vue)
- [Integrations.vue](file://resources/js/pages/radio/Integrations.vue)
- [Plugins.vue](file://resources/js/pages/radio/Plugins.vue)
- [Settings.vue](file://resources/js/pages/radio/Settings.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)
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
This document explains the radio station lifecycle management system, focusing on:
- Multi-step creation wizard workflow (basic info, provider selection, connection URL configuration, technical settings)
- Station update process with a tabbed interface covering general settings, streaming configuration, metadata, artwork, automation rules, lyrics integration, monitoring, premium features, SEO optimization, and advanced options
- Station deletion process including data cleanup and backup considerations
- Practical examples for configuring streaming protocols, automated workflows, and managing dependencies
- Validation rules, error handling, and rollback procedures for failed operations

The system is implemented as a modular feature within a Laravel application using Inertia.js for the frontend. The Radio module encapsulates controllers, actions, services, providers, models, migrations, routes, and Vue pages that together implement the full lifecycle.

## Project Structure
At a high level, the Radio module organizes functionality by concern:
- Controllers handle HTTP requests and delegate to Actions
- Actions orchestrate business logic and coordinate Services
- Services implement cross-cutting concerns like health checks, metadata, artwork resolution, lyrics, revisions, and provider management
- Providers implement protocol-specific behavior for Icecast, Shoutcast, AzuraCast, and Manual modes
- Models represent persistent entities such as stations, images, lyrics cache, health logs, promotions, analytics, audit logs, and revisions
- Migrations define database schema
- Routes expose endpoints for admin and API usage
- Vue pages implement the UI for creation wizard, editing tabs, monitoring, lyrics management, integrations, plugins, settings, and listing

```mermaid
graph TB
subgraph "Frontend"
CW["CreateWizard.vue"]
EDIT["Edit.vue"]
MON["Monitoring.vue"]
LYR["LyricsManager.vue"]
INT["Integrations.vue"]
PLG["Plugins.vue"]
SET["Settings.vue"]
LIST["Stations.vue"]
end
subgraph "Backend - Controllers"
RC["Admin\\RadioController"]
end
subgraph "Backend - Actions"
CSA["CreateStationAction"]
USA["UpdateStationAction"]
DSA["DeleteStationAction"]
BPA["BuildStationProfileAction"]
VSA["ValidateStationAction"]
DSA2["DiscoverStationAction"]
RMA["RefreshMetadataAction"]
end
subgraph "Backend - Services"
PM["ProviderManager"]
HSL["HealthService"]
MS["MetadataService"]
ARM["ArtworkResolverManager"]
LS["LyricsService"]
SRS["StationRevisionService"]
UNS["UrlNormalizationService"]
end
subgraph "Backend - Providers"
IC["IcecastProvider"]
SC["ShoutcastProvider"]
AC["AzuraCastProvider"]
MP["ManualProvider"]
end
subgraph "Backend - Models"
RS["RadioStation"]
RSI["RadioStationImage"]
RLC["RadioLyricsCache"]
RHL["RadioStationHealthLog"]
RSP["RadioStationPromotion"]
RSA["RadioStationAnalytics"]
RAL["RadioAuditLog"]
RSR["RadioStationRevision"]
end
CW --> RC
EDIT --> RC
MON --> RC
LYR --> RC
INT --> RC
PLG --> RC
SET --> RC
LIST --> RC
RC --> CSA
RC --> USA
RC --> DSA
RC --> VSA
RC --> DSA2
RC --> RMA
CSA --> BPA
CSA --> PM
CSA --> HSL
CSA --> MS
CSA --> ARM
CSA --> LS
CSA --> SRS
USA --> BPA
USA --> PM
USA --> HSL
USA --> MS
USA --> ARM
USA --> LS
USA --> SRS
DSA --> SRS
PM --> IC
PM --> SC
PM --> AC
PM --> MP
CSA --> RS
USA --> RS
DSA --> RS
BPA --> UNS
HSL --> RHL
MS --> RLC
ARM --> RSI
LS --> RLC
SRS --> RSR
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [LyricsManager.vue](file://resources/js/pages/radio/LyricsManager.vue)
- [Integrations.vue](file://resources/js/pages/radio/Integrations.vue)
- [Plugins.vue](file://resources/js/pages/radio/Plugins.vue)
- [Settings.vue](file://resources/js/pages/radio/Settings.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [web.php](file://modules/Radio/Routes/web.php)
- [api.php](file://modules/Radio/Routes/api.php)
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [Monitoring.vue](file://resources/js/pages/radio/Monitoring.vue)
- [LyricsManager.vue](file://resources/js/pages/radio/LyricsManager.vue)
- [Integrations.vue](file://resources/js/pages/radio/Integrations.vue)
- [Plugins.vue](file://resources/js/pages/radio/Plugins.vue)
- [Settings.vue](file://resources/js/pages/radio/Settings.vue)
- [Stations.vue](file://resources/js/pages/radio/Stations.vue)

## Core Components
- Creation flow:
  - Frontend wizard collects basic information, provider type, connection URL, and technical settings
  - Backend validates input via request classes and orchestrates creation through an action
  - Provider manager selects the appropriate provider implementation based on selected type
  - Health and metadata services perform initial checks and fetch baseline data
  - Revisions service records a snapshot for future rollback
- Update flow:
  - Tabbed edit page updates general settings, streaming config, metadata, artwork, automation rules, lyrics, monitoring, premium features, SEO, and advanced options
  - Validation ensures integrity before applying changes
  - Revisions capture pre-change state; failures can trigger rollback
- Deletion flow:
  - Action removes or archives related records, cleans up artifacts, and logs the operation
  - Audit log captures who deleted what and when

Key responsibilities:
- Controllers: route requests to actions and return responses
- Actions: implement use cases (create, update, delete, validate, discover, refresh metadata)
- Services: provide reusable capabilities (health, metadata, artwork, lyrics, revisions, URL normalization)
- Providers: implement protocol-specific behaviors
- Models: persist domain data
- Routes: define endpoints for admin and API
- Vue pages: implement user-facing flows

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [UrlNormalizationService.php](file://modules/Radio/Services/UrlNormalizationService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)

## Architecture Overview
The system follows a layered architecture:
- Presentation layer: Inertia.js Vue pages drive multi-step wizards and tabbed interfaces
- Application layer: Controllers accept requests and delegate to Actions
- Domain layer: Actions orchestrate Services and interact with Providers and Models
- Infrastructure layer: Database migrations, file storage, external APIs (streaming servers, lyrics/artwork providers)

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "CreateWizard.vue"
participant C as "RadioController"
participant A as "CreateStationAction"
participant P as "ProviderManager"
participant PR as "Provider (Icecast/Shoutcast/AzuraCast/Manual)"
participant HS as "HealthService"
participant MS as "MetadataService"
participant AR as "ArtworkResolverManager"
participant LY as "LyricsService"
participant RV as "StationRevisionService"
participant DB as "Models (RadioStation, etc.)"
U->>FE : Fill steps (basic info, provider, URL, tech settings)
FE->>C : Submit create request
C->>A : CreateStationAction : : handle(request)
A->>P : Resolve provider by type
P-->>A : Provider instance
A->>PR : Build profile / validate connection
A->>HS : Initial health check
A->>MS : Fetch baseline metadata
A->>AR : Resolve artwork if available
A->>LY : Preload lyrics cache if applicable
A->>RV : Record revision snapshot
A->>DB : Persist station and related entities
A-->>C : Result
C-->>FE : Success or errors
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Detailed Component Analysis

### Creation Wizard Workflow
The creation wizard guides users through:
- Basic information setup (name, description, category, tags, language, timezone)
- Provider selection (Icecast, Shoutcast, AzuraCast, Manual)
- Connection URL configuration (server host, port, mount point, credentials)
- Technical settings (bitrate, format, fallback stream, geo restrictions, CORS, logging)

Validation and processing:
- Request validation enforces required fields, formats, and constraints
- Profile builder constructs provider-specific configuration
- Provider performs connection tests and capability discovery
- Health and metadata services initialize baseline status and metadata
- Artwork resolver attempts to fetch cover art from configured sources
- Lyrics service preloads cached lyrics where possible
- Revision service records a snapshot for potential rollback
- Persistence saves station and related entities

```mermaid
flowchart TD
Start(["Start Wizard"]) --> Step1["Step 1: Basic Information"]
Step1 --> Step2["Step 2: Provider Selection"]
Step2 --> Step3["Step 3: Connection URL Configuration"]
Step3 --> Step4["Step 4: Technical Settings"]
Step4 --> Validate["Validate Input"]
Validate --> Valid{"Valid?"}
Valid --> |No| ShowErrors["Show Validation Errors"]
Valid --> |Yes| BuildProfile["Build Station Profile"]
BuildProfile --> Connect["Connect & Discover"]
Connect --> HealthCheck["Run Health Check"]
HealthCheck --> MetaFetch["Fetch Metadata"]
MetaFetch --> Artwork["Resolve Artwork"]
Artwork --> Lyrics["Preload Lyrics Cache"]
Lyrics --> Snapshot["Record Revision Snapshot"]
Snapshot --> Save["Persist Station"]
Save --> Done(["Done"])
ShowErrors --> End(["Exit"])
Done --> End
```

**Diagram sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)

**Section sources**
- [CreateWizard.vue](file://resources/js/pages/radio/CreateWizard.vue)
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)

### Provider Selection and Connection URL Configuration
Supported providers:
- Icecast: standard mount-based streaming server
- Shoutcast: DNAS-based streaming server
- AzuraCast: managed radio platform with API access
- Manual: manual entry without auto-discovery

Connection URL configuration includes:
- Protocol and host
- Port and path/mount
- Authentication credentials
- Optional parameters (e.g., JSON vs XML metadata endpoints)

Provider contract and manager:
- ProviderContract defines common methods for connection, discovery, and metadata retrieval
- ProviderManager resolves the correct provider implementation based on selection
- Each provider implements protocol-specific logic

```mermaid
classDiagram
class ProviderContract {
+connect() bool
+discover() DiscoveryResult
+getMetadata() MetadataInfo
+getListeners() ListenersInfo
+getHealth() HealthInfo
}
class ProviderManager {
+resolve(type) ProviderContract
}
class IcecastProvider
class ShoutcastProvider
class AzuraCastProvider
class ManualProvider
ProviderContract <|.. IcecastProvider
ProviderContract <|.. ShoutcastProvider
ProviderContract <|.. AzuraCastProvider
ProviderContract <|.. ManualProvider
ProviderManager --> ProviderContract : "returns"
```

**Diagram sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

**Section sources**
- [ProviderContract.php](file://modules/Radio/Contracts/ProviderContract.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)

### Station Update Process (Tabbed Interface)
The edit page provides tabs for:
- General settings: name, description, categories, tags, visibility
- Streaming configuration: provider, connection URL, technical settings
- Metadata management: title, artist, album, genre, language, timezone
- Artwork handling: upload, crop, proxy, caching
- Automation rules: playlists, scheduling, transitions
- Lyrics integration: source selection, caching, sync
- Monitoring setup: health checks, alerts, thresholds
- Premium features: advanced analytics, branding, custom domains
- SEO optimization: meta tags, social cards, sitemap entries
- Advanced options: CORS, logging, rate limits, feature flags

Processing:
- Validation per tab ensures correctness
- Profile builder applies changes to provider configuration
- Health and metadata services re-check connectivity and content
- Artwork and lyrics services update caches
- Revision service records pre-update snapshot
- On failure, rollback restores previous revision

```mermaid
sequenceDiagram
participant U as "User"
participant FE as "Edit.vue"
participant C as "RadioController"
participant A as "UpdateStationAction"
participant P as "ProviderManager"
participant PR as "Provider"
participant HS as "HealthService"
participant MS as "MetadataService"
participant AR as "ArtworkResolverManager"
participant LY as "LyricsService"
participant RV as "StationRevisionService"
participant DB as "Models"
U->>FE : Edit tabs and submit
FE->>C : Update request
C->>A : UpdateStationAction : : handle(id, request)
A->>RV : Record pre-update snapshot
A->>P : Resolve provider
A->>PR : Apply new configuration
A->>HS : Re-run health check
A->>MS : Refresh metadata
A->>AR : Update artwork cache
A->>LY : Sync lyrics cache
A->>DB : Persist updated station
A-->>C : Result
C-->>FE : Success or errors
```

**Diagram sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [Edit.vue](file://resources/js/pages/radio/Edit.vue)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)

### Station Deletion Process
Deletion involves:
- Verifying permissions and ownership
- Recording an audit log entry
- Archiving or removing related entities (images, lyrics cache, health logs, promotions, analytics)
- Cleaning up temporary files and caches
- Optionally creating a backup snapshot before removal
- Rolling back if any step fails

```mermaid
flowchart TD
Start(["Delete Station"]) --> Verify["Verify Permissions"]
Verify --> Snapshot["Backup Snapshot"]
Snapshot --> Cleanup["Cleanup Related Data"]
Cleanup --> RemoveFiles["Remove Artwork/Lyrics Files"]
RemoveFiles --> Log["Write Audit Log"]
Log --> Confirm{"All Steps Successful?"}
Confirm --> |No| Rollback["Rollback Changes"]
Confirm --> |Yes| Done(["Deleted"])
Rollback --> Error(["Abort and Report"])
```

**Diagram sources**
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

**Section sources**
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)

### Practical Examples

#### Configuring Different Streaming Protocols
- Icecast:
  - Select provider Icecast
  - Provide host, port, mount path, and password
  - Validate connection and test metadata endpoint
- Shoutcast:
  - Select provider Shoutcast
  - Provide host, port, admin credentials
  - Validate connection and test metadata endpoint
- AzuraCast:
  - Select provider AzuraCast
  - Provide base URL and API key
  - Validate API access and discover stations
- Manual:
  - Select provider Manual
  - Enter direct stream URL and optional metadata URL
  - Validate connectivity and metadata parsing

**Section sources**
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)

#### Setting Up Automated Workflows
- Automation rules:
  - Define playlists and schedules
  - Configure transitions and crossfades
  - Set fallback streams for outages
- Metadata automation:
  - Enable automatic metadata fetching
  - Normalize titles and artists
  - Cache results for performance
- Lyrics automation:
  - Choose lyrics provider
  - Schedule periodic sync
  - Fallback to local cache

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)

#### Managing Station Dependencies
- Artwork dependencies:
  - Resolver manager coordinates multiple sources
  - Normalization improves matching accuracy
- Lyrics dependencies:
  - Multiple providers supported
  - Manager selects best match
- Health and monitoring:
  - Periodic checks ensure availability
  - Alerts notify operators

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)

### Validation Rules
Common validation rules include:
- Required fields: station name, provider type, connection URL
- Format constraints: valid URLs, ports, passwords
- Uniqueness: station name uniqueness per owner
- Range constraints: bitrate, buffer size, timeout values
- Cross-field validation: provider-specific requirements

Validation occurs at:
- Request classes for create/update
- Action-level validation for complex scenarios
- Provider-specific validation during connection tests

**Section sources**
- [CreateStationRequest.php](file://modules/Radio/Http/Requests/Admin/CreateStationRequest.php)
- [UpdateStationRequest.php](file://modules/Radio/Http/Requests/Admin/UpdateStationRequest.php)
- [ValidateRequest.php](file://modules/Radio/Http/Requests/Admin/ValidateRequest.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)

### Error Handling and Rollback Procedures
Error handling strategies:
- Validation errors returned to the frontend with field-level messages
- Provider connection errors surfaced with actionable hints
- External API failures handled with retries and fallbacks
- Transactional persistence ensures consistency

Rollback procedures:
- Revision snapshots captured before critical operations
- On failure, restore previous revision state
- Audit logs record all changes and failures

**Section sources**
- [StationRevisionService.php](file://modules/Radio/Services/StationRevisionService.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)

## Dependency Analysis
Component relationships:
- Controllers depend on Actions
- Actions depend on Services and Providers
- Services depend on Models and external APIs
- Providers implement contracts and are resolved by ProviderManager
- Frontend pages call backend endpoints via routes

```mermaid
graph LR
FE["Vue Pages"] --> CTRL["Controllers"]
CTRL --> ACT["Actions"]
ACT --> SVC["Services"]
ACT --> PROV["Providers"]
SVC --> MOD["Models"]
PROV --> EXT["External APIs"]
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

## Performance Considerations
- Caching:
  - Metadata and lyrics caches reduce external API calls
  - Artwork caching minimizes repeated downloads
- Asynchronous processing:
  - Use queues for heavy tasks like discovery and metadata refresh
- Connection pooling:
  - Reuse HTTP connections to streaming servers
- Rate limiting:
  - Respect provider quotas and avoid throttling
- Indexing:
  - Optimize database queries with proper indexes on frequently accessed fields

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Connection failures:
  - Verify host, port, mount path, and credentials
  - Check firewall and network policies
  - Inspect health logs for latency and errors
- Metadata not updating:
  - Confirm metadata endpoint format
  - Test provider-specific discovery
  - Review metadata service logs
- Artwork not resolving:
  - Validate resolver configuration
  - Check external service availability
  - Normalize track names for better matching
- Lyrics missing:
  - Ensure provider credentials are set
  - Trigger manual sync
  - Review lyrics cache table for duplicates

Operational checks:
- Monitor health logs and alerts
- Review audit logs for change history
- Use validation endpoints to pre-check configurations

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)

## Conclusion
The radio station lifecycle management system provides a robust, extensible framework for creating, updating, and deleting stations across multiple streaming protocols. It emphasizes validation, error handling, and rollback safety while offering rich features for metadata, artwork, lyrics, monitoring, and automation. The modular design enables easy extension with new providers and services, ensuring long-term maintainability and scalability.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Database Schema Highlights
Key tables and relationships:
- Stations and core attributes
- Images for artwork and logos
- Lyrics cache for quick retrieval
- Health logs for monitoring
- Promotions and analytics for insights
- Audit logs for compliance
- Revisions for rollback

```mermaid
erDiagram
RADIO_STATION {
int id PK
string name
string description
string provider_type
string connection_url
json settings
timestamp created_at
timestamp updated_at
}
RADIO_STATION_IMAGE {
int id PK
int station_id FK
string url
string type
timestamp created_at
}
RADIO_LYRICS_CACHE {
int id PK
int station_id FK
string track_key
text lyrics
timestamp created_at
}
RADIO_STATION_HEALTH_LOG {
int id PK
int station_id FK
json details
timestamp checked_at
}
RADIO_STATION_PROMOTION {
int id PK
int station_id FK
string title
text content
timestamp starts_at
timestamp ends_at
}
RADIO_STATION_ANALYTICS {
int id PK
int station_id FK
json metrics
timestamp recorded_at
}
RADIO_AUDIT_LOG {
int id PK
int station_id FK
string action
json payload
timestamp created_at
}
RADIO_STATION_REVISION {
int id PK
int station_id FK
json snapshot
timestamp created_at
}
RADIO_STATION ||--o{ RADIO_STATION_IMAGE : "has many"
RADIO_STATION ||--o{ RADIO_LYRICS_CACHE : "has many"
RADIO_STATION ||--o{ RADIO_STATION_HEALTH_LOG : "has many"
RADIO_STATION ||--o{ RADIO_STATION_PROMOTION : "has many"
RADIO_STATION ||--o{ RADIO_STATION_ANALYTICS : "has many"
RADIO_STATION ||--o{ RADIO_AUDIT_LOG : "has many"
RADIO_STATION ||--o{ RADIO_STATION_REVISION : "has many"
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationImage.php](file://modules/Radio/Models/RadioStationImage.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioStationPromotion.php](file://modules/Radio/Models/RadioStationPromotion.php)
- [RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [RadioAuditLog.php](file://modules/Radio/Models/RadioAuditLog.php)
- [RadioStationRevision.php](file://modules/Radio/Models/RadioStationRevision.php)