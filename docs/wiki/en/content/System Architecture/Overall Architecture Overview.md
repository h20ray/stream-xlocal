# Overall Architecture Overview

<cite>
**Referenced Files in This Document**
- [app.blade.php](file://resources/views/app.blade.php)
- [index.php](file://public/index.php)
- [bootstrap/app.php](file://bootstrap/app.php)
- [routes/web.php](file://routes/web.php)
- [routes/admin.php](file://routes/admin.php)
- [routes/settings.php](file://routes/settings.php)
- [config/inertia.php](file://config/inertia.php)
- [Http/Middleware/HandleInertiaRequests.php](file://app/Http/Middleware/HandleInertiaRequests.php)
- [Http/Controllers/Controller.php](file://app/Http/Controllers/Controller.php)
- [Http/Controllers/Admin/UserController.php](file://app/Http/Controllers/Admin/UserController.php)
- [Http/Controllers/Settings/ProfileController.php](file://app/Http/Controllers/Settings/ProfileController.php)
- [Http/Controllers/InstallController.php](file://app/Http/Controllers/InstallController.php)
- [Http/Controllers/PwaController.php](file://app/Http/Controllers/PwaController.php)
- [Http/Controllers/RouteAliasController.php](file://app/Http/Controllers/RouteAliasController.php)
- [Services/ThemeService.php](file://app/Services/ThemeService.php)
- [Models/User.php](file://app/Models/User.php)
- [Models/Setting.php](file://app/Models/Setting.php)
- [Modules/Radio/Http/Controllers/PublicApiController.php](file://modules/Radio/Http/Controllers/PublicApiController.php)
- [Modules/Radio/Http/Controllers/Front/RadioController.php](file://modules/Radio/Http/Controllers/Front/RadioController.php)
- [Modules/Radio/Http/Controllers/Front/MetadataController.php](file://modules/Radio/Http/Controllers/Front/MetadataController.php)
- [Modules/Radio/Http/Controllers/Front/LyricsController.php](file://modules/Radio/Http/Controllers/Front/LyricsController.php)
- [Modules/Radio/Http/Controllers/Front/ArtworkProxyController.php](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php)
- [Modules/Radio/Http/Controllers/Front/SongRequestController.php](file://modules/Radio/Http/Controllers/Front/SongRequestController.php)
- [Modules/Radio/Http/Controllers/Front/StationController.php](file://modules/Radio/Http/Controllers/Front/StationController.php)
- [Modules/Radio/Http/Controllers/Admin/RadioController.php](file://modules/Radio/Http/Controllers/Admin/RadioController.php)
- [Modules/Radio/Http/Controllers/Admin/RadioSettingsController.php](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php)
- [Modules/Radio/Http/Controllers/Admin/StationCategoryController.php](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php)
- [Modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php)
- [Modules/Radio/Http/Controllers/Admin/StationImportExportController.php](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php)
- [Modules/Radio/Http/Controllers/Admin/StationLyricsController.php](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php)
- [Modules/Radio/Http/Controllers/Admin/StationMonitoringController.php](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php)
- [Modules/Radio/Services/StationService.php](file://modules/Radio/Services/StationService.php)
- [Modules/Radio/Services/HealthService.php](file://modules/Radio/Services/HealthService.php)
- [Modules/Radio/Services/MetadataService.php](file://modules/Radio/Services/MetadataService.php)
- [Modules/Radio/Services/DiscoveryService.php](file://modules/Radio/Services/DiscoveryService.php)
- [Modules/Radio/Services/ProviderManager.php](file://modules/Radio/Services/ProviderManager.php)
- [Modules/Radio/Services/Artwork/ArtworkResolverManager.php](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php)
- [Modules/Radio/Services/Lyrics/LyricsService.php](file://modules/Radio/Services/Lyrics/LyricsService.php)
- [Modules/Radio/Models/RadioStation.php](file://modules/Radio/Models/RadioStation.php)
- [Modules/Radio/Models/RadioMetadataCache.php](file://modules/Radio/Models/RadioMetadataCache.php)
- [Modules/Radio/Models/RadioSongHistory.php](file://modules/Radio/Models/RadioSongHistory.php)
- [Modules/Radio/Models/RadioLyricsCache.php](file://modules/Radio/Models/RadioLyricsCache.php)
- [Modules/Radio/Models/RadioStationHealthLog.php](file://modules/Radio/Models/RadioStationHealthLog.php)
- [Modules/Radio/Models/RadioStationAnalytics.php](file://modules/Radio/Models/RadioStationAnalytics.php)
- [Modules/Radio/Events/StationCreated.php](file://modules/Radio/Events/StationCreated.php)
- [Modules/Radio/Events/StationUpdated.php](file://modules/Radio/Events/StationUpdated.php)
- [Modules/Radio/Events/TrackChanged.php](file://modules/Radio/Events/TrackChanged.php)
- [Modules/Radio/Jobs/DiscoverStationJob.php](file://modules/Radio/Jobs/DiscoverStationJob.php)
- [Modules/Radio/Jobs/HealthCheckJob.php](file://modules/Radio/Jobs/HealthCheckJob.php)
- [Modules/Radio/Jobs/FetchMetadataJob.php](file://modules/Radio/Jobs/FetchMetadataJob.php)
- [Modules/Radio/Jobs/ValidateStationJob.php](file://modules/Radio/Jobs/ValidateStationJob.php)
- [Modules/Banner/Http/Controllers/Admin/BannerController.php](file://modules/Banner/Http/Controllers/Admin/BannerController.php)
- [Modules/Banner/Http/Controllers/Admin/BannerSettingsController.php](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php)
- [Modules/Banner/Http/Controllers/Front/BannerController.php](file://modules/Banner/Http/Controllers/Front/BannerController.php)
- [Modules/Banner/Models/Banner.php](file://modules/Banner/Models/Banner.php)
- [Modules/Banner/Models/BannerClickLog.php](file://modules/Banner/Models/BannerClickLog.php)
- [Modules/Core/Services/MenuRegistry.php](file://modules/Core/Services/MenuRegistry.php)
- [resources/js/app.ts](file://resources/js/app.ts)
- [resources/js/pages/Dashboard.vue](file://resources/js/pages/Dashboard.vue)
- [resources/js/pages/auth/Login.vue](file://resources/js/pages/auth/Login.vue)
- [resources/js/pages/radio/Stations.vue](file://resources/js/pages/radio/Stations.vue)
- [resources/js/composables/useNowPlaying.ts](file://resources/js/composables/useNowPlaying.ts)
- [resources/js/composables/useRadioSSE.ts](file://resources/js/composables/useRadioSSE.ts)
- [resources/js/lib/flashToast.ts](file://resources/js/lib/flashToast.ts)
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
This document explains Stream XLocal’s overall architecture, focusing on the hybrid MVC design that combines a Laravel backend with a Vue.js frontend via Inertia.js. It details how HTTP requests traverse controllers into services and models, and how responses are rendered to SPA pages through Inertia. The guide also clarifies separation of concerns between the backend API layer and frontend components, and highlights service-oriented principles and clean boundaries across layers.

## Project Structure
Stream XLocal follows a layered, module-driven structure:
- Public entrypoint bootstraps Laravel and serves both traditional routes and Inertia-powered SPA routes.
- Routes are organized by domain (web, admin, settings, radio front/public APIs).
- Controllers orchestrate requests, delegate business logic to services, and return data to Inertia or JSON APIs.
- Services encapsulate domain logic and coordinate models, jobs, events, and external providers.
- Models represent persistent entities and relationships.
- Modules encapsulate feature domains (Radio, Banner, Core) with their own routes, controllers, services, models, migrations, and tests.
- Frontend is a Vue 3 SPA built with Vite, composed of pages, layouts, components, composables, and shared utilities. Inertia bridges server-side data to client-side pages.

```mermaid
graph TB
Client["Browser<br/>Vue SPA"] --> InertiaJS["Inertia.js Bridge"]
InertiaJS --> Laravel["Laravel Application"]
Laravel --> Router["Routes<br/>web/admin/settings/radio"]
Router --> Controllers["Controllers"]
Controllers --> Services["Domain Services"]
Services --> Models["Eloquent Models"]
Services --> Jobs["Queued Jobs"]
Services --> Events["Domain Events"]
Services --> External["External Providers<br/>Artwork/Lyrics/Discovery"]
Models --> DB[("Database")]
Controllers --> InertiaJS
InertiaJS --> Client
```

**Diagram sources**
- [index.php:1-20](file://public/index.php#L1-L20)
- [bootstrap/app.php:1-40](file://bootstrap/app.php#L1-L40)
- [routes/web.php:1-40](file://routes/web.php#L1-L40)
- [routes/admin.php:1-40](file://routes/admin.php#L1-L40)
- [routes/settings.php:1-40](file://routes/settings.php#L1-L40)
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)

**Section sources**
- [index.php:1-20](file://public/index.php#L1-L20)
- [bootstrap/app.php:1-40](file://bootstrap/app.php#L1-L40)
- [routes/web.php:1-40](file://routes/web.php#L1-L40)
- [routes/admin.php:1-40](file://routes/admin.php#L1-L40)
- [routes/settings.php:1-40](file://routes/settings.php#L1-L40)
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)

## Core Components
- Entry point and bootstrap: public/index.php initializes the framework; bootstrap/app.php configures middleware and providers.
- Routing: routes/web.php, routes/admin.php, routes/settings.php define web and admin routes; modules register additional routes for radio and banner features.
- Inertia integration: config/inertia.php and HandleInertiaRequests middleware prepare shared data and render Inertia responses.
- Controllers: thin orchestrators delegating to services; examples include Admin and Settings controllers under app/Http/Controllers and module-specific controllers.
- Services: domain logic encapsulated in services such as ThemeService and Radio services (StationService, HealthService, MetadataService, DiscoveryService, ProviderManager, ArtworkResolverManager, LyricsService).
- Models: Eloquent models for core entities (User, Setting) and domain entities (RadioStation, caches, analytics, health logs).
- Frontend: resources/js/app.ts boots the Vue SPA; pages map to Inertia routes; composables handle real-time updates and UI state; shared utilities manage notifications and theme.

**Section sources**
- [index.php:1-20](file://public/index.php#L1-L20)
- [bootstrap/app.php:1-40](file://bootstrap/app.php#L1-L40)
- [routes/web.php:1-40](file://routes/web.php#L1-L40)
- [routes/admin.php:1-40](file://routes/admin.php#L1-L40)
- [routes/settings.php:1-40](file://routes/settings.php#L1-L40)
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)
- [Http/Controllers/Controller.php:1-40](file://app/Http/Controllers/Controller.php#L1-L40)
- [Services/ThemeService.php:1-60](file://app/Services/ThemeService.php#L1-L60)
- [Models/User.php:1-60](file://app/Models/User.php#L1-L60)
- [Models/Setting.php:1-60](file://app/Models/Setting.php#L1-L60)
- [resources/js/app.ts:1-40](file://resources/js/app.ts#L1-L40)

## Architecture Overview
The system implements a hybrid MVC pattern:
- Traditional MVC for route handling, request validation, and response rendering.
- Service-oriented architecture for business logic, ensuring controllers remain thin and focused on coordination.
- Inertia.js provides seamless SPA routing without building a separate REST API for page views; controllers return data structures consumed by Vue pages.
- Module boundaries isolate feature domains (Radio, Banner, Core), each owning its routes, controllers, services, models, and assets.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant Inertia as "Inertia.js"
participant Laravel as "Laravel App"
participant Controller as "Controller"
participant Service as "Service Layer"
participant Model as "Eloquent Model"
participant DB as "Database"
Browser->>Inertia : "GET /admin/users"
Inertia->>Laravel : "HTTP Request"
Laravel->>Controller : "Dispatch Route"
Controller->>Service : "Invoke business logic"
Service->>Model : "Query/Update data"
Model->>DB : "SQL Query"
DB-->>Model : "Records"
Model-->>Service : "Entities"
Service-->>Controller : "DTOs/Arrays"
Controller-->>Inertia : "Page Data"
Inertia-->>Browser : "Rendered Vue Page"
```

**Diagram sources**
- [routes/web.php:1-40](file://routes/web.php#L1-L40)
- [routes/admin.php:1-40](file://routes/admin.php#L1-L40)
- [Http/Controllers/Admin/UserController.php:1-60](file://app/Http/Controllers/Admin/UserController.php#L1-L60)
- [Services/ThemeService.php:1-60](file://app/Services/ThemeService.php#L1-L60)
- [Models/User.php:1-60](file://app/Models/User.php#L1-L60)
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)

## Detailed Component Analysis

### Inertia Integration and Shared Data
- Inertia configuration centralizes view rendering behavior and shared data injection.
- HandleInertiaRequests middleware enriches responses with global context (e.g., user, theme, flash messages).
- Blade template app.blade.php mounts the Vue application and loads compiled assets.

```mermaid
flowchart TD
Start(["Incoming Request"]) --> CheckInertia{"Is Inertia Request?"}
CheckInertia --> |Yes| PrepareData["Prepare Shared Data<br/>via Middleware"]
PrepareData --> RenderView["Render Inertia View<br/>with Page Props"]
RenderView --> End(["Response Sent"])
CheckInertia --> |No| Traditional["Traditional Response"]
Traditional --> End
```

**Diagram sources**
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)
- [app.blade.php:1-40](file://resources/views/app.blade.php#L1-L40)

**Section sources**
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)
- [app.blade.php:1-40](file://resources/views/app.blade.php#L1-L40)

### Backend API Layer vs Frontend SPA Components
- Backend API layer:
  - Controllers validate input using Form Requests and delegate to services.
  - Services implement domain rules, orchestrate models, and interact with external providers.
  - Models encapsulate persistence and relationships.
- Frontend SPA components:
  - Pages consume controller-provided data via Inertia props.
  - Composables encapsulate reusable logic (e.g., now playing, SSE streams).
  - UI components focus on presentation and user interactions.

```mermaid
classDiagram
class UserController {
+listUsers()
+storeUser(request)
+updateUser(request)
+deleteUser(id)
}
class ProfileController {
+showProfile()
+updateProfile(request)
+deleteProfile(request)
}
class StationService {
+createStation(data)
+updateStation(id, data)
+discoverStations(query)
+healthCheck(stationId)
}
class MetadataService {
+fetchMetadata(trackInfo)
+cacheMetadata(metadata)
}
class LyricsService {
+getLyrics(trackInfo)
+cacheLyrics(lyrics)
}
class ArtworkResolverManager {
+resolveArtwork(trackInfo)
+storeArtwork(imagePath)
}
class RadioStation {
+id
+name
+url
+status
}
class User {
+id
+email
+role
}
UserController --> StationService : "delegates"
ProfileController --> User : "manages"
StationService --> MetadataService : "uses"
StationService --> LyricsService : "uses"
StationService --> ArtworkResolverManager : "uses"
StationService --> RadioStation : "persists"
```

**Diagram sources**
- [Http/Controllers/Admin/UserController.php:1-60](file://app/Http/Controllers/Admin/UserController.php#L1-L60)
- [Http/Controllers/Settings/ProfileController.php:1-60](file://app/Http/Controllers/Settings/ProfileController.php#L1-L60)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Services/MetadataService.php:1-120](file://modules/Radio/Services/MetadataService.php#L1-L120)
- [Modules/Radio/Services/Lyrics/LyricsService.php:1-120](file://modules/Radio/Services/Lyrics/LyricsService.php#L1-L120)
- [Modules/Radio/Services/Artwork/ArtworkResolverManager.php:1-120](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Models/User.php:1-120](file://app/Models/User.php#L1-L120)

**Section sources**
- [Http/Controllers/Admin/UserController.php:1-60](file://app/Http/Controllers/Admin/UserController.php#L1-L60)
- [Http/Controllers/Settings/ProfileController.php:1-60](file://app/Http/Controllers/Settings/ProfileController.php#L1-L60)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Services/MetadataService.php:1-120](file://modules/Radio/Services/MetadataService.php#L1-L120)
- [Modules/Radio/Services/Lyrics/LyricsService.php:1-120](file://modules/Radio/Services/Lyrics/LyricsService.php#L1-L120)
- [Modules/Radio/Services/Artwork/ArtworkResolverManager.php:1-120](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Models/User.php:1-120](file://app/Models/User.php#L1-L120)

### Real-Time Updates and SSE Integration
- Frontend uses composables to subscribe to server-sent events (SSE) for live updates (e.g., now playing, station status).
- Controllers expose endpoints that stream event data; clients maintain connections and update reactive state.

```mermaid
sequenceDiagram
participant Vue as "Vue Page"
participant Composable as "useRadioSSE.ts"
participant API as "Frontend API Endpoint"
participant Controller as "Front Controller"
participant Service as "StationService"
participant Model as "RadioStation"
Vue->>Composable : "Initialize SSE subscription"
Composable->>API : "Open SSE connection"
API->>Controller : "Handle SSE request"
Controller->>Service : "Fetch current status"
Service->>Model : "Read latest state"
Model-->>Service : "State"
Service-->>Controller : "Event payload"
Controller-->>Composable : "Stream events"
Composable-->>Vue : "Update reactive state"
```

**Diagram sources**
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/composables/useNowPlaying.ts:1-120](file://resources/js/composables/useNowPlaying.ts#L1-L120)
- [Modules/Radio/Http/Controllers/Front/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Front/RadioController.php#L1-L120)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)

**Section sources**
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/composables/useNowPlaying.ts:1-120](file://resources/js/composables/useNowPlaying.ts#L1-L120)
- [Modules/Radio/Http/Controllers/Front/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Front/RadioController.php#L1-L120)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)

### Installation and PWA Flow
- InstallController handles initial setup steps and persists configuration.
- PwaController serves progressive web app assets and manifest metadata.
- These flows demonstrate clear separation between setup tasks and runtime operations.

```mermaid
flowchart TD
A["Visit /install"] --> B["InstallController::handle"]
B --> C["Persist Configuration"]
C --> D["Redirect to Dashboard"]
E["Visit /pwa/*"] --> F["PwaController::serve"]
F --> G["Return Manifest/Assets"]
```

**Diagram sources**
- [Http/Controllers/InstallController.php:1-120](file://app/Http/Controllers/InstallController.php#L1-L120)
- [Http/Controllers/PwaController.php:1-120](file://app/Http/Controllers/PwaController.php#L1-L120)

**Section sources**
- [Http/Controllers/InstallController.php:1-120](file://app/Http/Controllers/InstallController.php#L1-L120)
- [Http/Controllers/PwaController.php:1-120](file://app/Http/Controllers/PwaController.php#L1-L120)

### Module Boundaries: Radio and Banner
- Radio module encapsulates station management, discovery, lyrics, artwork, monitoring, and analytics.
- Banner module manages banners, click logs, and settings.
- Each module owns its routes, controllers, services, models, migrations, and tests, promoting cohesion and loose coupling.

```mermaid
graph TB
subgraph "Radio Module"
RCtrl["Controllers"]
RSvc["Services"]
RMod["Models"]
RJobs["Jobs"]
REvts["Events"]
end
subgraph "Banner Module"
BCtrl["Controllers"]
BMod["Models"]
end
RCtrl --> RSvc
RSvc --> RMod
RSvc --> RJobs
RSvc --> REvts
BCtrl --> BMod
```

**Diagram sources**
- [Modules/Radio/Http/Controllers/PublicApiController.php:1-120](file://modules/Radio/Http/Controllers/PublicApiController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Front/RadioController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/MetadataController.php:1-120](file://modules/Radio/Http/Controllers/Front/MetadataController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/LyricsController.php:1-120](file://modules/Radio/Http/Controllers/Front/LyricsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/ArtworkProxyController.php:1-120](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/SongRequestController.php:1-120](file://modules/Radio/Http/Controllers/Front/SongRequestController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/StationController.php:1-120](file://modules/Radio/Http/Controllers/Front/StationController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Admin/RadioController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/RadioSettingsController.php:1-120](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationCategoryController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationImportExportController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationLyricsController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationMonitoringController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php#L1-L120)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Services/HealthService.php:1-120](file://modules/Radio/Services/HealthService.php#L1-L120)
- [Modules/Radio/Services/MetadataService.php:1-120](file://modules/Radio/Services/MetadataService.php#L1-L120)
- [Modules/Radio/Services/DiscoveryService.php:1-120](file://modules/Radio/Services/DiscoveryService.php#L1-L120)
- [Modules/Radio/Services/ProviderManager.php:1-120](file://modules/Radio/Services/ProviderManager.php#L1-L120)
- [Modules/Radio/Services/Artwork/ArtworkResolverManager.php:1-120](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php#L1-L120)
- [Modules/Radio/Services/Lyrics/LyricsService.php:1-120](file://modules/Radio/Services/Lyrics/LyricsService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Modules/Radio/Models/RadioMetadataCache.php:1-120](file://modules/Radio/Models/RadioMetadataCache.php#L1-L120)
- [Modules/Radio/Models/RadioSongHistory.php:1-120](file://modules/Radio/Models/RadioSongHistory.php#L1-L120)
- [Modules/Radio/Models/RadioLyricsCache.php:1-120](file://modules/Radio/Models/RadioLyricsCache.php#L1-L120)
- [Modules/Radio/Models/RadioStationHealthLog.php:1-120](file://modules/Radio/Models/RadioStationHealthLog.php#L1-L120)
- [Modules/Radio/Models/RadioStationAnalytics.php:1-120](file://modules/Radio/Models/RadioStationAnalytics.php#L1-L120)
- [Modules/Radio/Events/StationCreated.php:1-60](file://modules/Radio/Events/StationCreated.php#L1-L60)
- [Modules/Radio/Events/StationUpdated.php:1-60](file://modules/Radio/Events/StationUpdated.php#L1-L60)
- [Modules/Radio/Events/TrackChanged.php:1-60](file://modules/Radio/Events/TrackChanged.php#L1-L60)
- [Modules/Radio/Jobs/DiscoverStationJob.php:1-120](file://modules/Radio/Jobs/DiscoverStationJob.php#L1-L120)
- [Modules/Radio/Jobs/HealthCheckJob.php:1-120](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L120)
- [Modules/Radio/Jobs/FetchMetadataJob.php:1-120](file://modules/Radio/Jobs/FetchMetadataJob.php#L1-L120)
- [Modules/Radio/Jobs/ValidateStationJob.php:1-120](file://modules/Radio/Jobs/ValidateStationJob.php#L1-L120)
- [Modules/Banner/Http/Controllers/Admin/BannerController.php:1-120](file://modules/Banner/Http/Controllers/Admin/BannerController.php#L1-L120)
- [Modules/Banner/Http/Controllers/Admin/BannerSettingsController.php:1-120](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php#L1-L120)
- [Modules/Banner/Http/Controllers/Front/BannerController.php:1-120](file://modules/Banner/Http/Controllers/Front/BannerController.php#L1-L120)
- [Modules/Banner/Models/Banner.php:1-120](file://modules/Banner/Models/Banner.php#L1-L120)
- [Modules/Banner/Models/BannerClickLog.php:1-120](file://modules/Banner/Models/BannerClickLog.php#L1-L120)

**Section sources**
- [Modules/Radio/Http/Controllers/PublicApiController.php:1-120](file://modules/Radio/Http/Controllers/PublicApiController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Front/RadioController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/MetadataController.php:1-120](file://modules/Radio/Http/Controllers/Front/MetadataController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/LyricsController.php:1-120](file://modules/Radio/Http/Controllers/Front/LyricsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/ArtworkProxyController.php:1-120](file://modules/Radio/Http/Controllers/Front/ArtworkProxyController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/SongRequestController.php:1-120](file://modules/Radio/Http/Controllers/Front/SongRequestController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Front/StationController.php:1-120](file://modules/Radio/Http/Controllers/Front/StationController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/RadioController.php:1-120](file://modules/Radio/Http/Controllers/Admin/RadioController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/RadioSettingsController.php:1-120](file://modules/Radio/Http/Controllers/Admin/RadioSettingsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationCategoryController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationCategoryController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationDiscoveryController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationImportExportController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationImportExportController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationLyricsController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationLyricsController.php#L1-L120)
- [Modules/Radio/Http/Controllers/Admin/StationMonitoringController.php:1-120](file://modules/Radio/Http/Controllers/Admin/StationMonitoringController.php#L1-L120)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Services/HealthService.php:1-120](file://modules/Radio/Services/HealthService.php#L1-L120)
- [Modules/Radio/Services/MetadataService.php:1-120](file://modules/Radio/Services/MetadataService.php#L1-L120)
- [Modules/Radio/Services/DiscoveryService.php:1-120](file://modules/Radio/Services/DiscoveryService.php#L1-L120)
- [Modules/Radio/Services/ProviderManager.php:1-120](file://modules/Radio/Services/ProviderManager.php#L1-L120)
- [Modules/Radio/Services/Artwork/ArtworkResolverManager.php:1-120](file://modules/Radio/Services/Artwork/ArtworkResolverManager.php#L1-L120)
- [Modules/Radio/Services/Lyrics/LyricsService.php:1-120](file://modules/Radio/Services/Lyrics/LyricsService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Modules/Radio/Models/RadioMetadataCache.php:1-120](file://modules/Radio/Models/RadioMetadataCache.php#L1-L120)
- [Modules/Radio/Models/RadioSongHistory.php:1-120](file://modules/Radio/Models/RadioSongHistory.php#L1-L120)
- [Modules/Radio/Models/RadioLyricsCache.php:1-120](file://modules/Radio/Models/RadioLyricsCache.php#L1-L120)
- [Modules/Radio/Models/RadioStationHealthLog.php:1-120](file://modules/Radio/Models/RadioStationHealthLog.php#L1-L120)
- [Modules/Radio/Models/RadioStationAnalytics.php:1-120](file://modules/Radio/Models/RadioStationAnalytics.php#L1-L120)
- [Modules/Radio/Events/StationCreated.php:1-60](file://modules/Radio/Events/StationCreated.php#L1-L60)
- [Modules/Radio/Events/StationUpdated.php:1-60](file://modules/Radio/Events/StationUpdated.php#L1-L60)
- [Modules/Radio/Events/TrackChanged.php:1-60](file://modules/Radio/Events/TrackChanged.php#L1-L60)
- [Modules/Radio/Jobs/DiscoverStationJob.php:1-120](file://modules/Radio/Jobs/DiscoverStationJob.php#L1-L120)
- [Modules/Radio/Jobs/HealthCheckJob.php:1-120](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L120)
- [Modules/Radio/Jobs/FetchMetadataJob.php:1-120](file://modules/Radio/Jobs/FetchMetadataJob.php#L1-L120)
- [Modules/Radio/Jobs/ValidateStationJob.php:1-120](file://modules/Radio/Jobs/ValidateStationJob.php#L1-L120)
- [Modules/Banner/Http/Controllers/Admin/BannerController.php:1-120](file://modules/Banner/Http/Controllers/Admin/BannerController.php#L1-L120)
- [Modules/Banner/Http/Controllers/Admin/BannerSettingsController.php:1-120](file://modules/Banner/Http/Controllers/Admin/BannerSettingsController.php#L1-L120)
- [Modules/Banner/Http/Controllers/Front/BannerController.php:1-120](file://modules/Banner/Http/Controllers/Front/BannerController.php#L1-L120)
- [Modules/Banner/Models/Banner.php:1-120](file://modules/Banner/Models/Banner.php#L1-L120)
- [Modules/Banner/Models/BannerClickLog.php:1-120](file://modules/Banner/Models/BannerClickLog.php#L1-L120)

### Frontend Composition and State Management
- resources/js/app.ts initializes the Vue application and registers plugins.
- Pages like Dashboard, Login, and Stations consume Inertia props and local state.
- Composables provide cross-cutting concerns: network status, appearance, player state, and SSE subscriptions.
- Utilities handle toast notifications and theme data.

```mermaid
graph TB
App["resources/js/app.ts"] --> Pages["Pages<br/>Dashboard.vue, Login.vue, Stations.vue"]
Pages --> Composables["Composables<br/>useNowPlaying.ts, useRadioSSE.ts"]
Composables --> Utils["Utilities<br/>flashToast.ts, themes-data.ts"]
```

**Diagram sources**
- [resources/js/app.ts:1-40](file://resources/js/app.ts#L1-L40)
- [resources/js/pages/Dashboard.vue:1-120](file://resources/js/pages/Dashboard.vue#L1-L120)
- [resources/js/pages/auth/Login.vue:1-120](file://resources/js/pages/auth/Login.vue#L1-L120)
- [resources/js/pages/radio/Stations.vue:1-120](file://resources/js/pages/radio/Stations.vue#L1-L120)
- [resources/js/composables/useNowPlaying.ts:1-120](file://resources/js/composables/useNowPlaying.ts#L1-L120)
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/lib/flashToast.ts:1-120](file://resources/js/lib/flashToast.ts#L1-L120)

**Section sources**
- [resources/js/app.ts:1-40](file://resources/js/app.ts#L1-L40)
- [resources/js/pages/Dashboard.vue:1-120](file://resources/js/pages/Dashboard.vue#L1-L120)
- [resources/js/pages/auth/Login.vue:1-120](file://resources/js/pages/auth/Login.vue#L1-L120)
- [resources/js/pages/radio/Stations.vue:1-120](file://resources/js/pages/radio/Stations.vue#L1-L120)
- [resources/js/composables/useNowPlaying.ts:1-120](file://resources/js/composables/useNowPlaying.ts#L1-L120)
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/lib/flashToast.ts:1-120](file://resources/js/lib/flashToast.ts#L1-L120)

## Dependency Analysis
- Controllers depend on services for business logic, maintaining thin orchestration responsibilities.
- Services depend on models for persistence and may dispatch jobs and raise events for asynchronous processing.
- Frontend pages depend on composables and utilities; they do not directly call backend services but consume Inertia props and API endpoints.
- Module boundaries reduce coupling between features; shared services (e.g., MenuRegistry) can be used across modules.

```mermaid
graph LR
Ctrl["Controllers"] --> Svc["Services"]
Svc --> Mod["Models"]
Svc --> Job["Jobs"]
Svc --> Ev["Events"]
FE["Vue Pages"] --> Comp["Composables"]
Comp --> Util["Utilities"]
FE --> API["API Endpoints"]
```

**Diagram sources**
- [Http/Controllers/Admin/UserController.php:1-60](file://app/Http/Controllers/Admin/UserController.php#L1-L60)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Modules/Radio/Jobs/HealthCheckJob.php:1-120](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L120)
- [Modules/Radio/Events/StationCreated.php:1-60](file://modules/Radio/Events/StationCreated.php#L1-L60)
- [resources/js/pages/radio/Stations.vue:1-120](file://resources/js/pages/radio/Stations.vue#L1-L120)
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/lib/flashToast.ts:1-120](file://resources/js/lib/flashToast.ts#L1-L120)

**Section sources**
- [Http/Controllers/Admin/UserController.php:1-60](file://app/Http/Controllers/Admin/UserController.php#L1-L60)
- [Modules/Radio/Services/StationService.php:1-120](file://modules/Radio/Services/StationService.php#L1-L120)
- [Modules/Radio/Models/RadioStation.php:1-120](file://modules/Radio/Models/RadioStation.php#L1-L120)
- [Modules/Radio/Jobs/HealthCheckJob.php:1-120](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L120)
- [Modules/Radio/Events/StationCreated.php:1-60](file://modules/Radio/Events/StationCreated.php#L1-L60)
- [resources/js/pages/radio/Stations.vue:1-120](file://resources/js/pages/radio/Stations.vue#L1-L120)
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)
- [resources/js/lib/flashToast.ts:1-120](file://resources/js/lib/flashToast.ts#L1-L120)

## Performance Considerations
- Use queued jobs for long-running tasks (discovery, health checks, metadata fetching) to keep request latency low.
- Cache frequently accessed data (metadata, lyrics, artwork) to reduce external calls and database load.
- Leverage Inertia’s efficient prop passing to minimize redundant requests.
- Optimize database queries in services and models; consider indexing and eager loading where appropriate.
- Monitor SSE connections and ensure proper cleanup on the client side.

## Troubleshooting Guide
- Verify Inertia configuration and middleware to ensure shared data is correctly injected.
- Inspect controller-to-service calls and model queries when responses are unexpected.
- Check job queues for failed background tasks and review logs for errors.
- Validate SSE endpoints and client-side subscriptions if real-time updates fail.
- Confirm module routes are registered and accessible.

**Section sources**
- [config/inertia.php:1-40](file://config/inertia.php#L1-L40)
- [Http/Middleware/HandleInertiaRequests.php:1-60](file://app/Http/Middleware/HandleInertiaRequests.php#L1-L60)
- [Modules/Radio/Jobs/HealthCheckJob.php:1-120](file://modules/Radio/Jobs/HealthCheckJob.php#L1-L120)
- [resources/js/composables/useRadioSSE.ts:1-120](file://resources/js/composables/useRadioSSE.ts#L1-L120)

## Conclusion
Stream XLocal adopts a hybrid MVC architecture enhanced by service-oriented principles and modular design. Controllers orchestrate requests, services encapsulate domain logic, and models persist data. Inertia seamlessly connects Laravel backends with Vue.js frontends, enabling SPA-like experiences while retaining server-rendered simplicity. Clear module boundaries and well-defined layer responsibilities promote maintainability, scalability, and testability.