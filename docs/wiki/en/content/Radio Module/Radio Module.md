# Radio Module

<cite>
**Referenced Files in This Document**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RevmaProvider.php](file://modules/Radio/Providers/Revma/RevmaProvider.php)
- [RadioJarProvider.php](file://modules/Radio/Providers/RadioJar/RadioJarProvider.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [StationResource.php](file://modules/Radio/Http/Resources/StationResource.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)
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
The Radio module is the core feature of Stream XLocal that manages radio stations and networks, integrates with multiple streaming protocols (Icecast, Shoutcast, AzuraCast, Revma, RadioJar, or manual entry), and provides automated discovery, validation, health monitoring, and status tracking. It includes a robust metadata management system with artwork resolution from external APIs (Spotify, iTunes, Last.fm) and a lyrics service with provider abstraction, search algorithms, and caching strategies. The module supports both manual station entry and automated discovery, tracks station lifecycle from creation to active broadcasting, and exposes admin and front-end APIs for full control and consumption.

## Project Structure
The Radio module follows a modular architecture organized by features: Actions, Contracts, DTOs, Database, Events, HTTP Controllers, Jobs, Models, Providers, Routes, Services, and configuration. Key directories include:
- Actions: Encapsulate use cases like creating, discovering, validating, updating, deleting stations, refreshing metadata, and building profiles.
- Contracts: Define interfaces for providers, artwork resolvers, and lyrics providers.
- DTOs: Data transfer objects for structured responses and internal data flow.
- Database: Migrations and seeders for schema and reference data.
- Events: Domain events for station lifecycle and updates.
- HTTP: Admin and front-end controllers, requests, and resources.
- Jobs: Background tasks for discovery, validation, health checks, metadata fetching, metadata harvesting, and GeoIP database updates.
- Models: Eloquent models for persistence (19 models: stations, health logs, metadata/lyrics caches, tracks and track variants, networks, sanitization rules, harvester logs, genres/categories/collections, song history, station images/promotions/revisions/analytics, audit logs, taxonomies).
- Providers: Protocol-specific integrations for Icecast, Shoutcast, AzuraCast, Revma, RadioJar, and Manual entry.
- Services: Core orchestration services including StationService, DiscoveryService, HealthService, MetadataService, ProviderManager, Artwork resolver manager, and Lyrics service manager.
- Config: Module configuration options.

```mermaid
graph TB
subgraph "Radio Module"
A["Actions"] --> B["Services"]
C["Providers"] --> B
D["Jobs"] --> B
E["Models"] --> B
F["Contracts"] --> B
G["DTOs"] --> B
H["Events"] --> B
I["HTTP Controllers"] --> B
J["Routes"] --> I
K["Config"] --> B
end
```

**Section sources**
- [RadioServiceProvider.php](file://modules/Radio/Providers/RadioServiceProvider.php)
- [radio.php](file://modules/Radio/Config/radio.php)

## Core Components
- StationService: Orchestrates station operations, coordinates actions, jobs, and services for lifecycle management.
- DiscoveryService: Manages automated station discovery across supported providers and validates discovered entries.
- HealthService: Performs periodic health checks, aggregates status, and logs latency and availability.
- MetadataService: Handles metadata enrichment, artwork resolution, and caching strategies.
- ProviderManager: Registers and resolves protocol-specific providers (Icecast, Shoutcast, AzuraCast, Revma, RadioJar, Manual).
- Artwork Resolver Manager: Coordinates multiple artwork resolvers (Spotify, iTunes, Last.fm) and fallback strategies.
- Lyrics Service: Abstraction over lyrics providers (Genius, Musixmatch, Chartlyrics, XLocal) with search, caching, and a force-refresh path that bypasses the cache.
- Stream Proxy: HMAC-signed URL-cloaking proxy (`StreamProxyController` + `UrlSafetyGuard`) that hides upstream stream URLs and blocks SSRF targets.
- Top Chart: Chart service (`Services/Analytics/TopChartService`) aggregating song history with per-track chart exclusions (`radio_tracks.is_chart_excluded`).
- GeoIp Service: Localized/proximity discovery using a MaxMind GeoIP database (`Services/GeoIp/`, scheduled `radio:update-geoip`).

Key responsibilities:
- Lifecycle transitions: Create -> Discover/Manual Entry -> Validate -> Active Broadcasting -> Monitor -> Update/Delete.
- Multi-protocol integration: Uniform interfaces via `ProviderContract`, `ArtworkResolverContract`, and `LyricsProviderContract` implementations.
- Metadata pipeline: Fetch, normalize, cache, and serve metadata and artwork.
- Lyrics pipeline: Search, resolve, cache, and serve lyrics content.

**Section sources**
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)

## Architecture Overview
The Radio module uses a layered architecture with clear separation between HTTP controllers, domain actions, services, providers, and background jobs. Providers implement a common contract to abstract streaming protocols. Services coordinate workflows and persist state through models. Jobs handle asynchronous tasks such as discovery, validation, health checks, and metadata fetching.

```mermaid
graph TB
subgraph "HTTP Layer"
RC["Admin RadioController"]
SC["Front StationController"]
MC["Front MetadataController"]
AC["Front ArtworkProxyController"]
LYC["Front LyricsController"]
end
subgraph "Domain Layer"
ACT["Actions (Create/Discover/Validate/Update/Delete/Refresh/Build)"]
SVC["Services (Station/Discovery/Health/Metadata)"]
PM["ProviderManager"]
ARM["ArtworkResolverManager"]
LPM["LyricsProviderManager"]
end
subgraph "Integration Layer"
IC["IcecastProvider"]
SHP["ShoutcastProvider"]
AZP["AzuraCastProvider"]
MP["ManualProvider"]
RVP["RevmaProvider"]
RJP["RadioJarProvider"]
SP["SpotifyArtworkResolver"]
IT["ItunesArtworkResolver"]
LF["LastfmArtworkResolver"]
GEN["GeniusLyricsProvider"]
MUS["MusixmatchProvider"]
CHL["ChartlyricsProvider"]
XL["XLocalProvider"]
end
subgraph "Persistence"
RS["RadioStation"]
RHL["RadioStationHealthLog"]
RMC["RadioMetadataCache"]
RLC["RadioLyricsCache"]
RT["RadioTrack"]
RTV["RadioTrackVariant"]
RN["RadioNetwork"]
RSR["RadioSanitizationRule"]
RSH["RadioSongHistory"]
RGC["RadioGenre / RadioCategory / RadioCollection"]
end
subgraph "Background Jobs"
HCJ["HealthCheckJob"]
HCSJ["HealthCheckStationJob"]
FMJ["FetchMetadataJob"]
FSMJ["FetchStationMetadataJob"]
VSJ["ValidateStationJob"]
DSJ["DiscoverStationJob"]
HMJ["HarvestStationMetadataJob"]
UGJ["UpdateGeoIpDatabaseJob"]
end
RC --> ACT
SC --> SVC
MC --> SVC
AC --> ARM
LYC --> LPM
ACT --> SVC
SVC --> PM
SVC --> ARM
SVC --> LPM
PM --> IC
PM --> SHP
PM --> AZP
PM --> MP
PM --> RVP
PM --> RJP
ARM --> SP
ARM --> IT
ARM --> LF
LPM --> GEN
LPM --> MUS
LPM --> CHL
LPM --> XL
SVC --> RS
SVC --> RHL
SVC --> RMC
SVC --> RT
SVC --> RN
SVC --> RLC
HCJ --> SVC
HCSJ --> SVC
FMJ --> SVC
FSMJ --> SVC
VSJ --> SVC
DSJ --> SVC
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [RefreshMetadataAction.php](file://modules/Radio/Actions/RefreshMetadataAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RevmaProvider.php](file://modules/Radio/Providers/Revma/RevmaProvider.php)
- [RadioJarProvider.php](file://modules/Radio/Providers/RadioJar/RadioJarProvider.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [FetchStationMetadataJob.php](file://modules/Radio/Jobs/FetchStationMetadataJob.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)

## Detailed Component Analysis

### Station Lifecycle Management
The station lifecycle spans creation, discovery/manual entry, validation, activation, monitoring, and deletion. Actions encapsulate each step, while services orchestrate them and interact with providers and background jobs.

```mermaid
sequenceDiagram
participant Admin as "Admin RadioController"
participant Action as "CreateStationAction"
participant Service as "StationService"
participant Job as "ValidateStationJob"
participant Provider as "ProviderManager"
participant Model as "RadioStation"
Admin->>Action : "create(request)"
Action->>Service : "build profile and persist"
Service->>Model : "save new station"
Service->>Job : "dispatch validate job"
Job->>Provider : "validate endpoint via provider"
Provider-->>Job : "validation result"
Job->>Model : "update status and logs"
Job-->>Admin : "notification on completion"
```

**Diagram sources**
- [RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)

**Section sources**
- [CreateStationAction.php](file://modules/Radio/Actions/CreateStationAction.php)
- [UpdateStationAction.php](file://modules/Radio/Actions/UpdateStationAction.php)
- [DeleteStationAction.php](file://modules/Radio/Actions/DeleteStationAction.php)
- [BuildStationProfileAction.php](file://modules/Radio/Actions/BuildStationProfileAction.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

### Automated Discovery and Validation
DiscoveryService coordinates multi-provider discovery and validation. Providers implement a unified interface to query endpoints and return standardized results. Jobs schedule discovery and validation asynchronously.

```mermaid
flowchart TD
Start(["Start Discovery"]) --> SelectProviders["Select Enabled Providers"]
SelectProviders --> QueryEndpoints["Query Endpoints per Provider"]
QueryEndpoints --> NormalizeResults["Normalize Results to DTO"]
NormalizeResults --> ValidateEntries["Validate Each Entry"]
ValidateEntries --> PersistCandidates["Persist Candidate Stations"]
PersistCandidates --> NotifyAdmin["Notify Admin of Candidates"]
NotifyAdmin --> End(["End Discovery"])
```

**Diagram sources**
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RevmaProvider.php](file://modules/Radio/Providers/Revma/RevmaProvider.php)
- [RadioJarProvider.php](file://modules/Radio/Providers/RadioJar/RadioJarProvider.php)

**Section sources**
- [DiscoverStationAction.php](file://modules/Radio/Actions/DiscoverStationAction.php)
- [DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [ValidateStationAction.php](file://modules/Radio/Actions/ValidateStationAction.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)

### Health Monitoring and Status Tracking
HealthService performs periodic checks using background jobs, records latency and availability, and updates station status. Health logs capture detailed metrics for analysis.

```mermaid
sequenceDiagram
participant Scheduler as "Scheduler"
participant Job as "HealthCheckJob"
participant Service as "HealthService"
participant Provider as "ProviderManager"
participant Model as "RadioStationHealthLog"
Scheduler->>Job : "run periodically"
Job->>Service : "check all stations"
Service->>Provider : "probe endpoints"
Provider-->>Service : "status + latency"
Service->>Model : "persist health log"
Service->>Model : "update station status"
Job-->>Scheduler : "completion report"
```

**Diagram sources**
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [HealthCheckStationJob.php](file://modules/Radio/Jobs/HealthCheckStationJob.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)

### Metadata Management and Artwork Resolution
MetadataService orchestrates metadata enrichment and artwork resolution. ArtworkResolverManager coordinates multiple resolvers with fallback strategies. Resolvers fetch images from Spotify, iTunes, and Last.fm based on artist/track matching.

```mermaid
classDiagram
class MetadataService {
+enrich(stationId)
+resolveArtwork(artist, track)
+cacheMetadata(data)
}
class ArtworkResolverManager {
+register(resolver)
+resolve(artist, track) string
+fallbackStrategy()
}
class SpotifyArtworkResolver {
+search(artist, track) string
}
class ItunesArtworkResolver {
+search(artist, track) string
}
class LastfmArtworkResolver {
+search(artist, track) string
}
MetadataService --> ArtworkResolverManager : "uses"
ArtworkResolverManager --> SpotifyArtworkResolver : "resolves"
ArtworkResolverManager --> ItunesArtworkResolver : "resolves"
ArtworkResolverManager --> LastfmArtworkResolver : "resolves"
```

**Diagram sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

**Section sources**
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)

### Lyrics Service Integration
LyricsService provides a unified API over multiple providers. LyricsProviderManager registers and selects providers. Providers include Genius, Musixmatch, Chartlyrics, and XLocal. Lyrics are cached for performance.

```mermaid
sequenceDiagram
participant Front as "Front LyricsController"
participant Service as "LyricsService"
participant Manager as "LyricsProviderManager"
participant Provider as "GeniusLyricsProvider"
participant Cache as "RadioLyricsCache"
Front->>Service : "search(artist, track)"
Service->>Manager : "get provider"
Manager->>Provider : "call search"
Provider-->>Manager : "lyrics or error"
Manager-->>Service : "result"
Service->>Cache : "store if found"
Service-->>Front : "lyrics payload"
```

**Diagram sources**
- [LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

**Section sources**
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

### Data Models and Schema
The database schema includes tables for stations, collections, song history, lyrics cache, health logs, analytics, audit logs, revisions, and phase 3 enhancements. Migrations define relationships and indexes for performance.

```mermaid
erDiagram
RADIO_STATION {
int id PK
string name
string url
enum status
json config
timestamp created_at
timestamp updated_at
}
RADIO_STATION_HEALTH_LOG {
int id PK
int station_id FK
boolean healthy
float latency_ms
timestamp checked_at
}
RADIO_METADATA_CACHE {
int id PK
int station_id FK
json metadata
timestamp cached_at
}
RADIO_LYRICS_CACHE {
int id PK
string artist
string track
text lyrics
timestamp cached_at
}
RADIO_STATION ||--o{ RADIO_STATION_HEALTH_LOG : "has many"
RADIO_STATION ||--o{ RADIO_METADATA_CACHE : "has many"
```

**Diagram sources**
- [2026_07_15_150000_create_radio_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_150000_create_radio_tables.php)
- [2026_07_15_180000_create_collections_table.php](file://modules/Radio/Database/Migrations/2026_07_15_180000_create_collections_table.php)
- [2026_07_15_190000_create_song_history_table.php](file://modules/Radio/Database/Migrations/2026_07_15_190000_create_song_history_table.php)
- [2026_07_15_200000_create_lyrics_cache_table.php](file://modules/Radio/Database/Migrations/2026_07_15_200000_create_lyrics_cache_table.php)
- [2026_07_15_220000_add_latency_to_health_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_220000_add_latency_to_health_logs_table.php)
- [2026_07_15_230000_create_radio_station_analytics_table.php](file://modules/Radio/Database/Migrations/2026_07_15_230000_create_radio_station_analytics_table.php)
- [2026_07_15_240000_create_audit_logs_table.php](file://modules/Radio/Database/Migrations/2026_07_15_240000_create_audit_logs_table.php)
- [2026_07_15_250000_create_revisions_table.php](file://modules/Radio/Database/Migrations/2026_07_15_250000_create_revisions_table.php)
- [2026_07_15_300000_create_phase_3_tables.php](file://modules/Radio/Database/Migrations/2026_07_15_300000_create_phase_3_tables.php)
- [2026_07_15_310000_seed_default_demo_station.php](file://modules/Radio/Database/Migrations/2026_07_15_310000_seed_default_demo_station.php)
- [2026_07_20_320000_add_city_to_radio_stations_table.php](file://modules/Radio/Database/Migrations/2026_07_20_320000_add_city_to_radio_stations_table.php)
- [2026_07_21_011000_change_promotions_timestamps_to_datetimes.php](file://modules/Radio/Database/Migrations/2026_07_21_011000_change_promotions_timestamps_to_datetimes.php)

**Section sources**
- [RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)

### Stream Proxy and URL Cloaking

Upstream stream URLs are never exposed to clients. `Http/Controllers/Front/StreamProxyController.php` serves audio through `radio/{id}/stream` (registered before the front routes so it is not shadowed by `radio/{country}/{slug}`), using HMAC-signed tokens so the token cannot be forged, while `Services/UrlSafetyGuard.php` validates outbound targets (scheme, host, private/loopback/link-local ranges) to prevent SSRF when resolving or probing remote streams.

### Tracks, Harvester and Chart Exclusions

- `RadioTrack` and `RadioTrackVariant` store canonical tracks resolved from song history by the metadata pipeline (`Services/Analytics/CanonicalTrackResolver`, `MetadataPipeline`); classification keeps advertisements, sweepers, and cue codes out of canonical tracks (`Services/Analytics/ContentClassifier`).
- `HarvestStationMetadataJob` and the `radio:harvest-metadata` schedule (every minute) backfill song history, recorded in `RadioHarvesterLog`.
- The Top Chart (`Front/TopChartController` + `Services/Analytics/TopChartService`) ranks aggregated plays and skips tracks flagged `is_chart_excluded` (admin exclusions persist on `radio_tracks`); the front page is `resources/js/pages/front/TopChart.vue` with chart components under `resources/js/pages/front/chart/`.

### GeoIp and Localized Discovery

`Services/GeoIp/` (built on `geoip2`) resolves visitor location for localized discovery and proximity station ranking (`ProximityStationResolver`). The Top Chart cache is proactively rebuilt by `Console/Commands/WarmTopChartCommand.php` (`radio:warm-top-chart {--limit=40} {--force}`, skipped when the Top Chart plugin is disabled). The MaxMind database is refreshed by `UpdateGeoIpDatabaseJob` and the scheduled `radio:update-geoip` command (Tue/Fri 04:00 UTC); admin endpoints live in `Admin/GeoIpAdminController.php`.

### Realtime Metadata Transport

Beyond SSE, the module broadcasts domain events (`TrackChanged`, `MetadataUpdated`, `ListenersUpdated`) over Laravel Reverb WebSockets. The frontend consumes them through three interchangeable transports: `resources/js/composables/useRadioSSE.ts`, `useRadioWebSocket.ts`, and `useRadioCentrifugo.ts`. Metadata flapping is debounced in `MetadataService` so rapidly alternating or stuck stream titles do not churn history and events.

## Dependency Analysis
The module exhibits low coupling through contracts and managers, enabling extensibility. Providers depend on ProviderManager; artwork resolvers depend on ArtworkResolverManager; lyrics providers depend on LyricsProviderManager. Services coordinate these components without tight coupling.

```mermaid
graph TB
PM["ProviderManager"] --> IC["IcecastProvider"]
PM --> SHP["ShoutcastProvider"]
PM --> AZP["AzuraCastProvider"]
PM --> MP["ManualProvider"]
ARM["ArtworkResolverManager"] --> SP["SpotifyArtworkResolver"]
ARM --> IT["ItunesArtworkResolver"]
ARM --> LF["LastfmArtworkResolver"]
LPM["LyricsProviderManager"] --> GEN["GeniusLyricsProvider"]
LPM --> MUS["MusixmatchProvider"]
LPM --> CHL["ChartlyricsProvider"]
LPM --> XL["XLocalProvider"]
SS["StationService"] --> PM
SS --> ARM
SS --> LPM
```

**Diagram sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RevmaProvider.php](file://modules/Radio/Providers/Revma/RevmaProvider.php)
- [RadioJarProvider.php](file://modules/Radio/Providers/RadioJar/RadioJarProvider.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [GeniusLyricsProvider.php](file://modules/Radio/Services/Lyrics/GeniusLyricsProvider.php)
- [MusixmatchProvider.php](file://modules/Radio/Services/Lyrics/MusixmatchProvider.php)
- [ChartlyricsProvider.php](file://modules/Radio/Services/Lyrics/ChartlyricsProvider.php)
- [XLocalProvider.php](file://modules/Radio/Services/Lyrics/XLocalProvider.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

**Section sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [LyricsProviderManager.php](file://modules/Radio/Services/Lyrics/LyricsProviderManager.php)
- [StationService.php](file://modules/Radio/Services/StationService.php)

## Performance Considerations
- Use background jobs for discovery, validation, health checks, and metadata fetching to avoid blocking HTTP requests.
- Cache metadata and lyrics aggressively with TTL-based expiration to reduce external API calls.
- Implement retry and backoff strategies for external API calls to improve resilience.
- Index frequently queried fields in database migrations for faster lookups.
- Prefer batch operations when updating station statuses or persisting health logs.
- Normalize URLs and metadata inputs to minimize redundant processing.

## Troubleshooting Guide
Common issues and resolutions:
- External API failures: Ensure proper error handling and fallback resolvers/providers. Check network connectivity and credentials.
- Health check timeouts: Adjust timeouts and intervals in configuration; monitor latency logs for anomalies.
- Metadata mismatches: Verify normalization logic and matcher algorithms; review cache invalidation policies.
- Lyrics retrieval errors: Validate provider keys and rate limits; inspect cache for stale entries.
- Station validation failures: Confirm endpoint accessibility and authentication parameters; review provider-specific requirements.

**Section sources**
- [HealthService.php](file://modules/Radio/Services/HealthService.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)

## Conclusion
The Radio module provides a comprehensive, extensible framework for managing radio stations across multiple streaming protocols. Its layered architecture, provider abstractions, and robust services enable automated discovery, validation, health monitoring, metadata enrichment, and lyrics retrieval. With strong caching strategies and background job processing, it balances performance and reliability. Extending the module with new protocols, artwork resolvers, or lyrics providers is straightforward through well-defined contracts and managers.

## Appendices

### Practical Examples

#### Adding a New Streaming Protocol
- Implement a new provider class implementing the provider contract.
- Register the provider in ProviderManager.
- Add configuration options in radio.php if needed.
- Test discovery and validation flows using existing jobs and actions.

**Section sources**
- [ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [radio.php](file://modules/Radio/Config/radio.php)
- [IcecastProvider.php](file://modules/Radio/Providers/Icecast/IcecastProvider.php)
- [ShoutcastProvider.php](file://modules/Radio/Providers/Shoutcast/ShoutcastProvider.php)
- [AzuraCastProvider.php](file://modules/Radio/Providers/AzuraCast/AzuraCastProvider.php)
- [ManualProvider.php](file://modules/Radio/Providers/Manual/ManualProvider.php)
- [RevmaProvider.php](file://modules/Radio/Providers/Revma/RevmaProvider.php)
- [RadioJarProvider.php](file://modules/Radio/Providers/RadioJar/RadioJarProvider.php)

#### Configuring Metadata Sources
- Enable desired artwork resolvers in ArtworkResolverManager.
- Set API keys and preferences in configuration.
- Use MetadataService to enrich station metadata and cache results.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)

#### Implementing Custom Artwork Resolvers
- Create a new resolver class implementing the artwork resolver contract.
- Register the resolver in ArtworkResolverManager.
- Integrate with MetadataService for automatic resolution and caching.

**Section sources**
- [ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [SpotifyArtworkResolver.php](file://modules/Radio/Services/Artwork/SpotifyArtworkResolver.php)
- [ItunesArtworkResolver.php](file://modules/Radio/Services/Artwork/ItunesArtworkResolver.php)
- [LastfmArtworkResolver.php](file://modules/Radio/Services/Artwork/LastfmArtworkResolver.php)